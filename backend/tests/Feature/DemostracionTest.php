<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemostracionTest extends TestCase
{
    public function test_lote_incompleto_se_detiene_y_preserva_el_producto(): void
    {
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        foreach (glob(database_path('migrations/*.php')) as $archivo) {
            (require $archivo)->up();
        }
        $this->actingAs(User::factory()->create(['email' => 'admin@glamora.test', 'role' => UserRole::Administrador]));
        $producto = \App\Models\Producto::factory()->create(['sku' => 'GL-S14-0', 'existencia' => 8]);
        try {
            $this->seed(Seeders\DemostracionIntegralSeeder::class);
            $this->fail('Se esperaba el bloqueo del lote.');
        } catch (\RuntimeException $error) {
            $this->assertStringContainsString('incompleto', $error->getMessage());
        }
        $this->assertSame(8, $producto->fresh()->existencia);
        $this->assertDatabaseCount('ventas', 0);
        $this->assertDatabaseCount('clientes', 0);
    }

    public function test_secuencia_completa_repetida_conserva_datos_e_inventario(): void
    {
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        Storage::fake('local');
        foreach (glob(database_path('migrations/*.php')) as $archivo) {
            (require $archivo)->up();
        }
        User::factory()->create(['email' => 'admin@glamora.test', 'role' => UserRole::Administrador]);
        $secuencia = [
            Seeders\ClienteDemoSeeder::class,
            Seeders\EmpleadoDemoSeeder::class,
            Seeders\ServicioDemoSeeder::class,
            Seeders\AgendaEmpleadoDemoSeeder::class,
            Seeders\ReservacionDemoSeeder::class,
            Seeders\ComercioDemoSeeder::class,
            Seeders\NominaDemoSeeder::class,
            Seeders\FidelidadDemoSeeder::class,
        ];
        $this->seed($secuencia);
        $tablas = ['clientes' => 20, 'empleados' => 12, 'servicios' => 15, 'reservaciones' => 20,
            'productos' => 20, 'pedidos' => 8, 'ventas' => 7, 'nominas' => 24];
        foreach ($tablas as $tabla => $cantidad) {
            $this->assertDatabaseCount($tabla, $cantidad);
        }
        $historial = [];
        foreach ([...array_keys($tablas), 'pagos', 'movimientos_inventario', 'movimientos_fidelidad', 'valoraciones_servicio'] as $tabla) {
            $historial[$tabla] = DB::table($tabla)->orderBy('id')->get()->toJson();
        }
        $this->seed($secuencia);
        foreach ($historial as $tabla => $antes) {
            $this->assertSame($antes, DB::table($tabla)->orderBy('id')->get()->toJson(), $tabla);
        }

        config(['fidelidad.activacion_utc' => '2020-01-01 00:00:00']);
        $this->seed(Seeders\DemostracionIntegralSeeder::class);
        foreach ($historial as $tabla => $antes) {
            $this->assertSame($antes, DB::table($tabla)->orderBy('id')->limit(count(json_decode($antes)))->get()->toJson(), $tabla);
        }
        foreach (['clientes' => 25, 'empleados' => 17, 'servicios' => 20, 'productos' => 23, 'reservaciones' => 35,
            'pedidos' => 20, 'ventas' => 22, 'pagos' => 22, 'valoraciones_servicio' => 15, 'usos_beneficio_cumpleanos' => 1] as $tabla => $cantidad) {
            $this->assertDatabaseCount($tabla, $cantidad);
        }
        $this->assertSame(15, DB::table('movimientos_fidelidad')->join('ventas', 'ventas.id', '=', 'venta_id')
            ->whereNotNull('reservacion_id')->where('ventas.estado', 'finalizada')->count());
        $this->assertSame(15, DB::table('valoraciones_servicio')->join('reservaciones', 'reservaciones.id', '=', 'reservacion_id')
            ->where('reservaciones.estado', 'completada')->count());
        $this->assertEmpty(DB::select('PRAGMA foreign_key_check'));
        $this->assertDatabaseCount('ausencias_empleado', 15);
        $this->assertDatabaseCount('nominas', 29);
        foreach (['pagada' => 2, 'aprobada' => 1, 'anulada' => 1, 'sin_saldo' => 1, 'borrador' => 24] as $estado => $cantidad) {
            $this->assertSame($cantidad, DB::table('nominas')->where('estado', $estado)->count());
        }
        $tablas = DB::table('sqlite_master')->where('type', 'table')->pluck('name');
        $huellas = fn () => $tablas->mapWithKeys(fn ($tabla) => [$tabla => hash('sha256', DB::table($tabla)->get()->toJson())])->all();
        $antes = $huellas();
        $this->seed(Seeders\DemostracionIntegralSeeder::class);
        $this->assertSame($antes, $huellas());
        foreach (['cliente0' => UserRole::Cliente, 'equipo0' => UserRole::Empleado, 'caja' => UserRole::RecepcionistaCajero] as $alias => $rol) {
            $correo = 'sala14-'.$alias.'@example.test';
            $clave = \Illuminate\Support\Str::random(24);
            $consola = \Mockery::mock(\Illuminate\Console\Command::class);
            $consola->shouldReceive('choice')->twice()->andReturn($correo);
            $consola->shouldReceive('secret')->twice()->andReturn($clave);
            $consola->shouldReceive('warn')->once();
            $cuentas = (new Seeders\CuentasSalaDemoSeeder)->setCommand($consola);
            $cuentas->run();
            $cuentas->run();
            $usuario = User::whereEmail($correo)->sole();
            $this->assertSame($rol, $usuario->role);
            $this->assertTrue(\Illuminate\Support\Facades\Hash::check($clave, $usuario->password));
            if ($alias !== 'caja') {
                $this->assertDatabaseHas($alias === 'cliente0' ? 'clientes' : 'empleados', ['correo_contacto' => $correo, 'user_id' => $usuario->id]);
            }
        }
    }
}
