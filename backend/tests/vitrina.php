<?php

// Lanzador local. Cada ejecución crea una vitrina nueva fuera del proyecto.
use App\Actions\GestionarComercio;
use App\Actions\GestionarReservacion;
use App\Enums\UserRole;
use App\Models\{Cliente, Empleado, Producto, User};
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\{Auth, DB};
use Illuminate\Support\Str;

if (!in_array(PHP_SAPI, ['cli', 'cli-server'], true)) {
    exit(1);
}
define('LARAVEL_START', microtime(true));
$preparar = PHP_SAPI === 'cli';
$dir = $preparar ? sys_get_temp_dir().'/glamora-'.bin2hex(random_bytes(12)) : getenv('VITRINA_DIR');
if ($preparar) {
    mkdir($dir, 0700);
    foreach (['app/private', 'framework/views', 'framework/sessions', 'logs'] as $sub) {
        mkdir("$dir/$sub", 0700, true);
    }
} elseif (!$dir || !is_file("$dir/demo.sqlite")) {
    exit(1);
} else {
    $path = realpath(__DIR__.'/../public'.rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)));
    if ($path && str_starts_with($path, realpath(__DIR__.'/../public').DIRECTORY_SEPARATOR)
        && is_file($path) && preg_match('/\.(css|js|png|jpg|svg|webp|woff2|ico)$/i', $path)) {
        return false;
    }
}
foreach ([
    'APP_ENV'=>$preparar ? 'testing' : 'local', 'APP_DEBUG'=>'false', 'APP_CONFIG_CACHE'=>"$dir/config.php",
    'APP_URL'=>'http://127.0.0.1:18764', 'LARAVEL_STORAGE_PATH'=>$dir,
    'DB_CONNECTION'=>'sqlite', 'DB_DATABASE'=>$preparar ? ':memory:' : "$dir/demo.sqlite",
    'DB_URL'=>'', 'SESSION_DRIVER'=>'file', 'SESSION_COOKIE'=>'vitrina_'.basename($dir),
    'CACHE_STORE'=>'array', 'MAIL_MAILER'=>'array', 'FILESYSTEM_DISK'=>'local',
    'VITRINA_DIR'=>$dir,
] as $key=>$value) {
    putenv("$key=$value");
    $_ENV[$key] = $_SERVER[$key] = $value;
}
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->useStoragePath($dir);
$app->booted(function () {
        Illuminate\Support\Facades\Event::listen(Illuminate\Auth\Events\Login::class, function ($event) {
            if ($event->user->email === 'anny@example.test' && !session()->has('carrito_glamora')) {
                session(['carrito_glamora'=>Producto::whereIn('sku', ['GL-S14-0','GL-S14-1'])->pluck('id')->mapWithKeys(fn ($id)=>[$id=>1])->all()]);
            }
        });
    });
if (!$preparar) {
    $app->handleRequest(Illuminate\Http\Request::capture());
    return;
}

$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') {
    throw new RuntimeException('Se requiere SQLite en memoria.');
}
$clave = $argv[1] ?? null;
$clave = $clave === '--verificar' ? Str::random(40) : (new Symfony\Component\Console\Helper\QuestionHelper())->ask(
    new Symfony\Component\Console\Input\ArrayInput([]),
    new Symfony\Component\Console\Output\ConsoleOutput(),
    (new Symfony\Component\Console\Question\Question('Elige una clave temporal de al menos 5 caracteres para Anny: '))->setHidden(true)->setHiddenFallback(false)
);
validator(['password'=>$clave], ['password'=>['required', new App\Rules\ClaveNueva]])->validate();
foreach (glob(database_path('migrations/*.php')) as $archivo) {
    (require $archivo)->up();
}
$admin = User::factory()->create(['email'=>'admin@glamora.test','role'=>UserRole::Administrador,'password'=>Str::random(40)]);
Auth::setUser($admin);
app(Database\Seeders\DemostracionIntegralSeeder::class)->setContainer($app)->run();
$cuenta = User::factory()->create(['name'=>'Anny','email'=>'anny@example.test','role'=>UserRole::Cliente,'password'=>$clave]);
unset($clave);
$cliente = Cliente::factory()->create(['user_id'=>$cuenta->id,'nombre'=>'Anny','telefono'=>'00001499',
    'correo_contacto'=>$cuenta->email,'fecha_nacimiento'=>now('America/Tegucigalpa')->startOfMonth()->subYears(25)]);
$agenda = app(GestionarReservacion::class);
$caja = app(GestionarComercio::class);
$hoy = CarbonImmutable::today('America/Tegucigalpa');
foreach ([-2,-1,1,2] as $i=>$semana) {
    $empleado = Empleado::where('correo_contacto',"sala14-equipo$i@example.test")->sole();
    $servicio = $empleado->servicios()->sole();
    $inicio = $hoy->startOfWeek(1)->addWeeks($semana)->addDays($i)->setTime(9, 0);
    try {
        if ($semana < 0) {
            CarbonImmutable::setTestNow($inicio->subDay()->utc());
        }
        $cita = $agenda->guardar(['cliente_id'=>$cliente->id,'inicio'=>$inicio->format('Y-m-d\TH:i'),
            'clave_solicitud'=>(string) Str::uuid(),'detalles'=>[['empleado_id'=>$empleado->id,'servicio_id'=>$servicio->id]]], $admin);
        if ($i !== 3) {
            $agenda->cambiar($cita->id, 'confirmar', $admin);
        }
    } finally {
        CarbonImmutable::setTestNow();
    }
    if ($semana < 0) {
        $agenda->cambiar($cita->id, 'completar', $admin);
        $venta = $caja->borrador(['cliente_id'=>$cliente->id,'reservacion_id'=>$cita->id,'clave_solicitud'=>(string) Str::uuid()]);
        $caja->cobrar($venta->id,false,(string) Str::uuid(),[['metodo'=>'efectivo','monto'=>$venta->total]]);
        if ($i === 0) {
            Auth::setUser($cuenta);
            app(App\Actions\GestionarValoracion::class)->crear($cliente,['reservacion_id'=>$cita->id,'servicio_id'=>$servicio->id,
                'estrellas'=>5,'comentario'=>'Me encantó el acabado natural.','estado'=>'pendiente']);
            Auth::setUser($admin);
        }
    }
}
foreach (['pendiente_retiro','listo_retiro','cancelado','retirado'] as $i=>$estado) {
    $producto = Producto::where('sku','GL-S14-'.min(2,$i))->sole();
    $pedido = $caja->pedir($cliente->id,[['id'=>$producto->id,'cantidad'=>$i===3 ? 3 : 1]],(string) Str::uuid());
    if ($i) {
        $caja->cambiarPedido($pedido->id,$i===2 ? 'cancelado' : 'listo_retiro');
    }
    if ($i===3) {
        $caja->cobrar($pedido->id,true,(string) Str::uuid(),[['metodo'=>'efectivo','monto'=>$pedido->total]]);
    }
}
echo json_encode(app(App\Actions\GestionarFidelidad::class)->saldo($cliente)).PHP_EOL;
if (in_array('--verificar', $argv, true)) {
    Auth::login($cuenta);
    if (count(session('carrito_glamora', [])) !== 2) {
        throw new RuntimeException('No se precargó el carrito.');
    }
    $factura = \App\Models\Venta::where('cliente_id', $cliente->id)->whereNotNull('reservacion_id')->firstOrFail();
    foreach ([route('comercio.factura-cita', $factura, false), route('comercio.comprobante', $factura, false), '/carrito','/mi-cuenta','/mis-reservaciones?vista=historial','/mis-pedidos','/mi-fidelidad','/cotizador'] as $url) {
        $respuesta = $app->make(Illuminate\Contracts\Http\Kernel::class)->handle(Illuminate\Http\Request::create($url));
        if (!$respuesta->isOk()) {
            throw new RuntimeException("No se pudo mostrar $url");
        }
        echo $url.' '.$respuesta->status().PHP_EOL;
    }
}
DB::statement('VACUUM INTO '.DB::connection()->getPdo()->quote("$dir/demo.sqlite"));
if (in_array('--verificar', $argv, true)) {
    $copia = new PDO('sqlite:'.$dir.'/demo.sqlite');
    echo 'Pedidos de prueba: '.$copia->query('SELECT count(*) FROM pedidos WHERE cliente_id='.(int)$cliente->id)->fetchColumn().PHP_EOL;
    exit;
}
echo "Vitrina local · anny@example.test · http://127.0.0.1:18764/mi-cuenta\n";
passthru(escapeshellarg(PHP_BINARY).' -S 127.0.0.1:18764 -t '.escapeshellarg(public_path()).' '.escapeshellarg(__FILE__));
