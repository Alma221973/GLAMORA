<?php

namespace Database\Seeders;

use App\Actions\GestionarComercio;
use App\Actions\GestionarFidelidad;
use App\Actions\GestionarInventario;
use App\Actions\GestionarNomina;
use App\Actions\DisponibilidadReservacion;
use App\Models\CondicionSalarial;
use App\Models\DetalleReservacion;
use App\Models\PeriodoNomina;
use App\Actions\GestionarReservacion;
use App\Actions\GestionarValoracion;
use App\Enums\UserRole;
use App\Models\Cliente;
use App\Models\Empleado;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Reservacion;
use App\Models\Servicio;
use App\Models\User;
use App\Models\Venta;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DemostracionIntegralSeeder extends Seeder
{
    private const GRUPO = 'da141400-a828-4405-';

    public function run(): void
    {
        $db = DB::connection();
        $local = app()->isLocal() && $db->getDriverName() === 'mysql' && $db->getDatabaseName() === 'glamora'
            && $db->getConfig('host') === '127.0.0.1' && (int) $db->getConfig('port') === 3307;
        $test = app()->runningUnitTests() && $db->getDriverName() === 'sqlite' && $db->getDatabaseName() === ':memory:';
        if (! $local && ! $test) {
            throw new RuntimeException('Destino de demostración no permitido.');
        }

        $guard = Auth::getDefaultDriver();
        $web = Auth::guard('web');
        $anterior = $web->user();
        try {
            $db->transaction(function () use ($web) {
                $admin = User::whereEmail('admin@glamora.test')->where('role', UserRole::Administrador->value)
                    ->lockForUpdate()->sole();
                Auth::shouldUse('web');
                $web->setUser($admin);
                if ($this->loteCompleto()) {
                    $this->personal($admin);
                    return;
                }

                $this->call([ClienteDemoSeeder::class, EmpleadoDemoSeeder::class, ServicioDemoSeeder::class]);
                if (! DB::table('nominas')->exists()) {
                    $this->call(NominaDemoSeeder::class);
                }
                if (! DB::table('productos')->exists() && ! DB::table('ventas')->exists() && ! DB::table('pedidos')->exists()) {
                    $this->call(ComercioDemoSeeder::class);
                }
                if (! DB::table('reservaciones')->exists() && ! DB::table('horarios_empleado')->exists()
                    && ! DB::table('empleado_servicio')->exists()) {
                    $this->call([AgendaEmpleadoDemoSeeder::class, ReservacionDemoSeeder::class]);
                }
                $this->visitas($admin);
                $this->pedidos();
                $this->personal($admin);
            });
        } finally {
            $anterior ? $web->setUser($anterior) : $web->forgetUser();
            Auth::shouldUse($guard);
        }
    }

    // Un lote parcial o ajeno requiere revisión antes de tocar existencias.
    private function loteCompleto(): bool
    {
        $cantidades = [
            Cliente::withTrashed()->where('correo_contacto', 'like', 'sala14-%@example.test')->count(),
            Empleado::withTrashed()->where('correo_contacto', 'like', 'sala14-%@example.test')->count(),
            Producto::withTrashed()->where('sku', 'like', 'GL-S14-%')->count(),
            Reservacion::withTrashed()->where('clave_solicitud', 'like', self::GRUPO.'%')->count(),
            Venta::withTrashed()->where('clave_solicitud', 'like', self::GRUPO.'%')->count(),
            Pedido::withTrashed()->where('clave_solicitud', 'like', self::GRUPO.'%')->count(),
        ];
        if ($cantidades === [5, 5, 3, 15, 15, 12]) {
            return true;
        }
        if (array_sum($cantidades)) {
            throw new RuntimeException('Hay marcas de un lote S14 incompleto. Revisa los registros antes de continuar.');
        }

        return false;
    }

    private function clave(int $tipo, int $indice): string
    {
        return self::GRUPO.sprintf('8%03d-%012d', $tipo, $indice);
    }

    private function imagen(string $carpeta, string $archivo, int $indice): string
    {
        $contenido = file_get_contents(__DIR__."/assets/$carpeta/$archivo.jpg");
        $ruta = $carpeta.'/'.$this->clave(6, $indice).'.jpg';
        $disco = Storage::disk('local');
        if (! $contenido || ($disco->exists($ruta) ? $disco->get($ruta) !== $contenido : ! $disco->put($ruta, $contenido))) {
            throw new RuntimeException('Comprueba la fotografía de muestra '.$archivo);
        }

        return $ruta;
    }

    private function visitas(User $admin): void
    {
        $ofertas = [
            ['Valentina Paz', 'Alba Ruiz', 'Estilista', 'Ondas suaves', 'Cabello', 480, 45, 'peinado-ocasion', 'Ondas ligeras con acabado flexible y brillo natural.'],
            ['Lidia Rivera', 'Irene Soto', 'Manicurista', 'Manicura nude', 'Uñas', 325, 40, 'manicura-clasica', 'Perfilado y esmaltado en tonos naturales.'],
            ['Mara Ortiz', 'Daniela León', 'Maquillista', 'Maquillaje de día', 'Maquillaje', 650, 60, 'maquillaje-social', 'Piel luminosa y definición suave de ojos y labios.'],
            ['Eva Cruz', 'Abril Lara', 'Especialista facial', 'Mascarilla calmante', 'Facial', 420, 35, 'hidratacion-facial', 'Hidratación ligera y masaje facial relajante.'],
            ['Inés Peña', 'Clara Solís', 'Especialista en cejas', 'Perfilado exprés', 'Mirada', 220, 25, 'diseno-cejas', 'Retoque del contorno para mantener la forma de tus cejas.'],
        ];
        $hoy = CarbonImmutable::today(Reservacion::ZONA_HORARIA);
        $agenda = app(GestionarReservacion::class);
        $caja = app(GestionarComercio::class);
        $opiniones = app(GestionarValoracion::class);
        $fidelidad = app(GestionarFidelidad::class);
        foreach ($ofertas as $i => [$nombre, $profesional, $cargo, $titulo, $categoria, $precio, $minutos, $foto, $descripcion]) {
            if (Servicio::withTrashed()->where('nombre', $titulo)->where('categoria', $categoria)->exists()) {
                throw new RuntimeException("Ya existe el servicio $titulo. Revisa la coincidencia antes de cargar el lote.");
            }
            $cliente = Cliente::factory()->create([
                'nombre' => $nombre, 'telefono' => "0000140$i", 'correo_contacto' => "sala14-cliente$i@example.test",
                'fecha_nacimiento' => $hoy->startOfMonth()->subMonths($i)->subYears(25 + $i)->addDays(4 + $i),
            ]);
            $empleado = Empleado::factory()->create([
                'nombre' => $profesional, 'cargo' => $cargo, 'telefono' => "0000150$i",
                'correo_contacto' => "sala14-equipo$i@example.test", 'fecha_ingreso' => $hoy->subYear(),
            ]);
            $servicio = Servicio::factory()->create([
                'nombre' => $titulo, 'categoria' => $categoria, 'descripcion' => $descripcion,
                'precio' => $precio.'.00', 'duracion_minutos' => $minutos, 'estado' => 'activo',
                'imagen_ruta' => $this->imagen('servicios', $foto, $i),
            ]);
            $empleado->servicios()->attach($servicio->id);
            foreach (config('reservaciones.horario_salon') as $dia => $tramos) {
                foreach ($tramos as [$desde, $hasta]) {
                    $empleado->horarios()->create(['dia_semana' => $dia, 'hora_inicio' => $desde.':00', 'hora_fin' => $hasta.':00']);
                }
            }
            foreach ([3, 2, 1] as $semana) {
                $n = 3 * $i + $semana;
                $inicio = $hoy->startOfWeek(1)->subWeeks($semana)->addDays($i)->setTime(10, 0);
                // Recrear la programación de una visita ficticia pasada. El cobro usa el reloj real.
                $reloj = CarbonImmutable::getTestNow();
                try {
                    CarbonImmutable::setTestNow($inicio->subDay()->utc());
                    $cita = $agenda->guardar([
                        'cliente_id' => $cliente->id, 'inicio' => $inicio->format('Y-m-d\TH:i'),
                        'clave_solicitud' => $this->clave(1, $n),
                        'detalles' => [['empleado_id' => $empleado->id, 'servicio_id' => $servicio->id]],
                    ], $admin);
                    $agenda->cambiar($cita->id, 'confirmar', $admin);
                } finally {
                    CarbonImmutable::setTestNow($reloj);
                }
                $agenda->cambiar($cita->id, 'completar', $admin);
                $venta = $caja->borrador(['cliente_id' => $cliente->id, 'reservacion_id' => $cita->id, 'clave_solicitud' => $this->clave(2, $n)]);
                $venta = $caja->cobrar($venta->id, false, $this->clave(3, $n), [['metodo' => 'efectivo', 'monto' => $venta->total]]);
                if ($n === 1 && $fidelidad->cumpleanos($cliente)['disponible']
                    && $venta->vendida_at->gte(CarbonImmutable::parse(config('fidelidad.activacion_utc'), 'UTC'))) {
                    $fidelidad->usarCumpleanos($venta);
                }
                $opinion = $opiniones->crear($cliente, [
                    'reservacion_id' => $cita->id, 'servicio_id' => $servicio->id,
                    'estrellas' => $semana === 2 ? 4 : 5, 'estado' => 'pendiente',
                    'comentario' => 'Demostración · '.$titulo.'. '.['', 'Me gustó mucho el resultado.', 'Atención amable y puntual.', 'El acabado fue muy natural.'][$semana],
                ]);
                if ($semana !== 1) {
                    $opiniones->moderar($opinion, ['estado' => 'publicada']);
                }
            }
        }
    }

    private function personal(User $admin): void
    {
        $hoy = CarbonImmutable::today(Reservacion::ZONA_HORARIA);
        $inicio = $hoy->startOfMonth()->subMonth();
        $fin = $inicio->endOfMonth();
        $gestion = app(GestionarNomina::class);
        $periodo = null;
        foreach (range(0, 4) as $i) {
            $empleado = Empleado::where('correo_contacto', "sala14-equipo$i@example.test")
                ->where('created_by', $admin->id)->where('estado', 'activo')->lockForUpdate()->sole();
            foreach (['Capacitación', 'Permiso personal', 'Taller técnico'] as $j => $motivo) {
                $marca = "S14 · $motivo";
                if ($empleado->ausencias()->withTrashed()->where('motivo', $marca)->exists()) {
                    continue;
                }
                $local = $hoy->startOfWeek(1)->addWeeks($j + 1)->addDays($i)->setTime(13 + $j, 0);
                $desde = $local->utc();
                $hasta = $desde->addHour();
                $turno = $empleado->horarios()->where('dia_semana', $local->dayOfWeekIso)
                    ->where('hora_inicio', '<=', $local->toTimeString())->where('hora_fin', '>=', $local->addHour()->toTimeString());
                $ocupado = DetalleReservacion::agendaVigente()->where('detalles_reservacion.empleado_id', $empleado->id)
                    ->where('detalles_reservacion.inicio_at', '<', $hasta)->where('detalles_reservacion.fin_at', '>', $desde);
                if (! DisponibilidadReservacion::dentroDelSalon($local->dayOfWeekIso, $local->toTimeString(), $local->addHour()->toTimeString())
                    || ! $turno->exists() || $ocupado->exists()
                    || $empleado->ausencias()->where('inicio_at', '<', $hasta)->where('fin_at', '>', $desde)->exists()) {
                    throw new RuntimeException("Revisa el turno y las citas de la ficha S14 $i antes de cargar ausencias.");
                }
                $empleado->ausencias()->create(['inicio_at' => $desde, 'fin_at' => $hasta, 'motivo' => $marca]);
            }

            // Nunca liquidar una condición salarial que ya existía.
            if (CondicionSalarial::withTrashed()->where('empleado_id', $empleado->id)->exists()) {
                continue;
            }
            if (! $periodo) {
                if (PeriodoNomina::withTrashed()->whereDate('fecha_inicio', '<=', $fin->toDateString())
                    ->whereDate('fecha_fin', '>=', $inicio->toDateString())->exists()) {
                    throw new RuntimeException('El mes anterior ya tiene un período. Se conserva la nómina existente.');
                }
                $periodo = $gestion->periodo(['fecha_inicio' => $inicio->toDateString(), 'fecha_fin' => $fin->toDateString()]);
            }
            $salario = (6000 + 250 * $i).'.00';
            $gestion->condicion(['empleado_id' => $empleado->id, 'vigente_desde' => $inicio->toDateString(),
                'salario_por_periodo' => $salario, 'porcentaje_comision' => '5.00']);
            $nomina = $gestion->generar(['empleado_id' => $empleado->id, 'periodo_nomina_id' => $periodo->id,
                'base_comisionable' => $i === 4 ? '0.00' : '2400.00', 'deducciones' => $i === 4 ? $salario : '100.00',
                'motivo_deduccion' => $i === 4 ? 'S14 · Anticipo ficticio completo' : 'S14 · Anticipo ficticio']);
            if ($i === 3) {
                $gestion->cambiar($nomina, 'anular');
                continue;
            }
            $nomina = $gestion->cambiar($nomina, 'aprobar');
            if ($i < 2) {
                $gestion->cambiar($nomina, 'pagar', $this->clave(7, $i));
            } elseif ($i === 4) {
                $gestion->cambiar($nomina, 'sin-saldo');
            }
        }
    }

    private function pedidos(): void
    {
        $caja = app(GestionarComercio::class);
        $inventario = app(GestionarInventario::class);
        $productos = [
            ['Champú de viaje', 'Cabello', 'Limpieza suave en formato compacto.', '01', 8],
            ['Aceite nutritivo de cutículas', 'Uñas', 'Cuidado diario para el contorno de las uñas.', '12', 13],
            ['Bruma refrescante', 'Facial', 'Bruma ligera para refrescar la piel durante el día.', '19', 21],
        ];
        foreach ($productos as $i => [$nombre, $categoria, $descripcion, $foto, $cantidad]) {
            $producto = Producto::factory()->create([
                'sku' => 'GL-S14-'.$i, 'nombre' => $nombre, 'categoria' => $categoria,
                'descripcion' => $descripcion, 'precio' => (125 + 45 * $i).'.00',
                'imagen_ruta' => $this->imagen('productos', 'GL-DEMO-'.$foto, $i),
            ]);
            $inventario->ajustar($producto->id, ['tipo' => 'entrada', 'cantidad' => $cantidad, 'clave_operacion' => $this->clave(4, $i)]);
            foreach (range(0, 3) as $j) {
                $n = 4 * $i + $j;
                $cliente = Cliente::where('correo_contacto', 'sala14-cliente'.($n % 5).'@example.test')->sole();
                $pedido = $caja->pedir($cliente->id, [['id' => $producto->id, 'cantidad' => 1 + $j % 2]], $this->clave(5, $n));
                if ($j > 0) {
                    $caja->cambiarPedido($pedido->id, $j === 3 ? 'cancelado' : 'listo_retiro');
                }
            }
        }
    }
}
