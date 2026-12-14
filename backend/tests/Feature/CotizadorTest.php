<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Empleado;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CotizadorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        foreach (glob(database_path('migrations/*.php')) as $archivo) {
            (require $archivo)->up();
        }
    }

    public function test_quote_sums_exact_prices_and_recalculates_current_prices(): void
    {
        [$uno, $dos, $inactivo] = $this->servicios();
        Auth::forgetGuards();
        $ruta = '/cotizador?'.http_build_query(['servicios' => [$uno->id, $dos->id]]);
        $this->get($ruta)->assertRedirect('/login');
        $this->actingAs(User::factory()->create(['role' => UserRole::Cliente]));
        $this->get($ruta)->assertOk()->assertSee('L 150.55')->assertSee('85 min')->assertSee('Restablecer')->assertDontSee($inactivo->nombre);
        $this->assertAuthenticated();
        $this->getJson('/cotizador?'.http_build_query(['servicios' => [$inactivo->id]]))->assertUnprocessable();
        $this->getJson('/cotizador?'.http_build_query(['servicios' => [$uno->id, $uno->id]]))->assertUnprocessable();
        Auth::forgetGuards();
        $this->getJson('/api/v1/cotizador')->assertUnauthorized();
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin);
        $uno->update(['precio' => '111.20']);
        $token = $admin->createToken('cotizador', ['profile:read'])->plainTextToken;
        Auth::forgetGuards();
        $this->withToken($token)->getJson('/api/v1'.$ruta)->assertOk()
            ->assertJsonPath('data.total', '161.65')->assertJsonPath('data.duracion_minutos', 85);
        $this->assertDatabaseCount('reservaciones', 0);
        $this->assertDatabaseCount('ventas', 0);
    }

    public function test_booking_requires_login_and_prefills_only_assignable_active_services(): void
    {
        [$uno, $dos, $inactivo] = $this->servicios();
        $profesional = Empleado::factory()->create();
        $profesional->servicios()->attach($uno);
        Auth::forgetGuards();
        $ruta = '/reservar?'.http_build_query(['servicios' => [$uno->id, $dos->id]]);
        $this->get($ruta)->assertRedirect(route('login'));
        $cliente = User::factory()->create(['role' => UserRole::Cliente]);
        $this->actingAs($cliente)->get($ruta)->assertOk()
            ->assertSee('Profesional para '.$uno->nombre)
            ->assertSee('no tienen un profesional habilitado')
            ->assertSee($dos->nombre);
        $this->getJson('/reservar?'.http_build_query(['servicios' => [$inactivo->id]]))->assertUnprocessable();
        $this->assertDatabaseCount('reservaciones', 0);
    }

    public function test_tienda_revalida_existencias_al_volver_del_login(): void
    {
        $this->servicios();
        $producto = \App\Models\Producto::factory()->create(['categoria' => 'Nutrición', 'existencia' => 3, 'reservadas' => 1, 'estado' => 'activo']);
        $clave = \Illuminate\Support\Str::random(24);
        $usuario = User::factory()->create(['role' => UserRole::Cliente, 'password' => $clave]);
        Auth::forgetGuards();
        $this->get('/productos')->assertOk()->assertSee('Todas las categorías')->assertSee('Nutrición')
            ->assertDontSee(sprintf('PRO-%04d', $producto->id))->assertSee('Comprar')->assertDontSee('Por página')->assertDontSee('Disponibilidad');
        $this->post('/carrito')->assertRedirect('/login');
        $this->post('/mis-pedidos')->assertRedirect('/login');
        $this->post('/reservar')->assertRedirect('/login');
        $ruta = '/comprar?producto='.$producto->id;
        $this->get($ruta)->assertRedirect('/login');
        DB::table('productos')->where('id', $producto->id)->update(['reservadas' => 3]);
        $this->post('/login', ['email' => $usuario->email, 'password' => $clave])->assertRedirect($ruta);
        $this->get($ruta)->assertOk()->assertSee($producto->nombre)->assertSee('Agotado')->assertDontSee('Agregar al carrito');
        $this->post('/carrito', ['producto_id' => $producto->id, 'cantidad' => 1])->assertSessionHasErrors('carrito');
        $this->assertDatabaseCount('pedidos', 0);
    }

    public function test_categorias_dinamicas_y_seleccion_de_cliente(): void
    {
        [$uno, $dos] = $this->servicios();
        foreach (range(1, 6) as $n) {
            Servicio::factory()->create(['categoria' => 'Grupo '.$n, 'nombre' => 'Tratamiento '.$n]);
        }
        Auth::forgetGuards();
        $this->get('/servicios')->assertDontSee(sprintf('SER-%04d', $uno->id))->assertSee('Cotizar y reservar')->assertDontSee('Por página');
        $ruta = '/cotizador?agregar='.$uno->id;
        $this->get($ruta)->assertRedirect('/login');
        $clave = \Illuminate\Support\Str::random(20);
        $this->post('/registro', ['nombre'=>'Luna Díaz', 'email'=>'luna@example.test', 'telefono'=>'98765432',
            'password'=>$clave, 'password_confirmation'=>$clave])->assertRedirect($ruta);
        $vista = $this->get($ruta)->assertOk()->assertSessionHas('cotizacion', [$uno->id])->assertSee('Mi cuenta');
        foreach (range(1,6) as $n) {
            $vista->assertSee('Grupo '.$n)->assertSee('Tratamiento '.$n);
        }
        $this->get('/cotizador?agregar='.$dos->id)->assertSee('150.55');
        $this->get('/productos')->assertOk()->assertSee('Mi cuenta');
        $this->get('/cotizador')->assertSee('85 min');
        $this->postJson('/cotizador', ['servicios'=>[$dos->id], 'precio'=>0])->assertJsonPath('data.total','50.45');
        $this->get('/reservar')->assertOk()->assertSessionHas('cotizacion', [$dos->id]);
        $this->get('/mi-perfil')->assertOk();
        $this->put('/mi-perfil', ['nombre'=>'Luna Paz','role'=>'administrador'])->assertSessionHasNoErrors();
        $this->assertSame(UserRole::Cliente, auth()->user()->fresh()->role);
        $this->actingAs(User::factory()->create(['role'=>UserRole::Empleado]))->get('/cotizador')->assertForbidden();
    }

    public function test_cuenta_personal_solo_para_clientes(): void
    {
        $this->get('/mi-cuenta')->assertRedirect('/login');
        foreach ([UserRole::Empleado, UserRole::Administrador, UserRole::RecepcionistaCajero] as $rol) {
            $this->actingAs(User::factory()->create(['role' => $rol]))->get('/mi-cuenta')->assertForbidden();
        }
        $cliente = User::factory()->create(['name' => 'Luna Díaz', 'role' => UserRole::Cliente]);
        $this->actingAs($cliente)->get('/productos')->assertSee(route('cuenta'))->assertDontSee('<summary>Mi cuenta', false);
        $cuenta = $this->withSession(['carrito_glamora' => [1 => 2, 2 => 3]])->get('/mi-cuenta')
            ->assertOk()->assertSee('Luna')->assertSee('5 unidades');
        foreach (['reservaciones.mias', 'comercio.carrito', 'comercio.mis-pedidos', 'fidelidad.tarjeta', 'perfil'] as $ruta) {
            $cuenta->assertSee(route($ruta));
        }
    }

    public function test_perfil_propio_actualiza_telefono_y_foto_privada(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $cuenta = User::factory()->create(['role' => UserRole::Cliente]);
        $this->actingAs($cuenta);
        $cliente = \App\Models\Cliente::factory()->create(['user_id' => $cuenta->id]);
        $foto = \Illuminate\Http\UploadedFile::fake()->createWithContent('perfil.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jR9sAAAAASUVORK5CYII='));
        $datos = ['nombre'=>'Luna Díaz','telefono'=>'98765432'];
        $this->put('/mi-perfil', $datos + ['foto'=>$foto])->assertSessionHasNoErrors();
        $this->assertSame('98765432', $cliente->fresh()->telefono);
        $this->get('/mi-perfil/foto')->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->put('/mi-perfil', ['telefono'=>'xx'] + $datos)->assertSessionHasErrors('telefono');
        $this->actingAs(User::factory()->create(['role'=>UserRole::Cliente]))->get('/mi-perfil/foto')->assertNotFound();
        $this->actingAs($cuenta)->put('/mi-perfil', $datos + ['quitar_foto'=>1])->assertSessionHasNoErrors();
        $this->get('/mi-perfil/foto')->assertNotFound();
    }

    private function servicios(): array
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin);

        return [
            Servicio::factory()->create(['nombre' => 'Corte editorial', 'precio' => '100.10', 'duracion_minutos' => 45]),
            Servicio::factory()->create(['nombre' => 'Mascarilla breve', 'precio' => '50.45', 'duracion_minutos' => 40]),
            Servicio::factory()->create(['nombre' => 'Servicio inactivo de prueba', 'estado' => 'inactivo']),
        ];
    }
}
