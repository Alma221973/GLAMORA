<?php

namespace Tests\Feature\Reservaciones;

use App\Enums\UserRole;
use App\Models\Cliente;
use App\Models\Empleado;
use App\Models\Reservacion;
use App\Models\Servicio;
use App\Models\User;
use Database\Seeders\AgendaEmpleadoDemoSeeder;
use Database\Seeders\ClienteDemoSeeder;
use Database\Seeders\ReservacionDemoSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReservacionModuloTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        foreach (glob(database_path('migrations/*.php')) as $archivo) {
            if (str_contains($archivo, 'make_telefono') || str_contains($archivo, '_create_cache_') || str_contains($archivo, '_create_jobs_')) {
                continue;
            }
            (require $archivo)->up();
        }
        $this->travelTo(now('UTC')->setDate(2030, 1, 6)->startOfDay());
        config(['reservaciones.horario_salon' => []]);
    }

    public function test_web_agenda_booking_status_trash_and_restore(): void
    {
        [$admin, $cliente, $empleado, $servicio] = $this->recursos();
        $this->actingAs($admin);
        $this->get('/admin/empleados/'.$empleado->id.'/agenda')->assertOk()->assertSee('Turnos semanales');
        $this->get('/admin/reservaciones/create')->assertOk()->assertSee('Todavía no hay horarios');
        $datos = $this->datos($cliente, $empleado, $servicio);

        $this->from('/admin/reservaciones/create')->post('/admin/reservaciones', $datos)->assertSessionHasErrors('reservacion');
        $this->assertDatabaseCount('reservaciones', 0);
        $this->configurar($empleado, $servicio);

        $this->get('/admin/reservaciones/create')->assertOk()->assertSee('Ver horarios disponibles');
        $this->post('/admin/reservaciones', $datos)->assertRedirect('/admin/reservaciones');
        $cita = Reservacion::sole();
        $this->assertSame($admin->id, $cita->created_by);
        $this->assertSame('2030-01-07 15:00:00', $cita->inicio_at->toDateTimeString());
        $this->get('/admin/reservaciones?q='.$cita->id.'&estado=pendiente')->assertOk()->assertSee('Cita '.$cita->referencia());
        $this->get('/admin/reservaciones/calendario?vista=semana&fecha=2030-01-07')->assertOk()->assertSee($servicio->nombre);
        $this->get('/admin/reservaciones/calendario?vista=dia&fecha=2030-01-07&empleado_id='.$empleado->id)
            ->assertOk()->assertSee($servicio->nombre)->assertSee('09:00')->assertDontSee('15:00');
        $this->get('/admin/reservaciones/calendario?vista=dia&fecha=2030-01-08')
            ->assertOk()->assertSee('Sin citas')->assertDontSee($servicio->nombre);
        $this->get('/admin/reservaciones/'.$cita->id)->assertOk()->assertSee('Confirmar cita');
        $this->get('/admin/reservaciones/'.$cita->id.'/edit')->assertOk()->assertSee('Reprogramar cita');
        $this->post('/admin/reservaciones/'.$cita->id.'/confirmar')->assertRedirect('/admin/reservaciones');
        $this->assertSame('confirmada', $cita->fresh()->estado);
        $this->post('/admin/reservaciones/'.$cita->id.'/cancelar')->assertRedirect('/admin/reservaciones');
        $this->delete('/admin/reservaciones/'.$cita->id)->assertRedirect('/admin/reservaciones');
        $this->assertSoftDeleted($cita);
        $this->get('/admin/reservaciones/papelera')->assertOk()->assertSee('Cita '.$cita->referencia());
        $this->post('/admin/reservaciones/'.$cita->id.'/restaurar')->assertRedirect('/admin/reservaciones');
        $this->assertSame('cancelada', $cita->fresh()->estado);
        $this->assertNull($cita->fresh()->deleted_by);
    }

    public function test_api_slots_conflicts_idempotency_and_historical_values(): void
    {
        [$admin, $cliente, $empleado, $servicio] = $this->recursos();
        $this->actingAs($admin);
        $this->configurar($empleado, $servicio);
        $datos = $this->datos($cliente, $empleado, $servicio);
        $this->bearer($admin, ['reservaciones:leer', 'reservaciones:escribir']);
        $base = '/api/v1/reservaciones';
        $this->getJson($base.'/disponibilidad?'.http_build_query($datos))->assertOk()->assertJsonFragment(['2030-01-07T09:00']);
        $id = $this->postJson($base, $datos)->assertCreated()->assertJsonPath('data.inicio', '2030-01-07T09:00:00-06:00')->json('data.id');
        $this->postJson($base, $datos)->assertOk()->assertJsonPath('data.id', $id);
        $this->assertDatabaseCount('reservaciones', 1);
        $this->postJson($base, array_replace($datos, ['inicio' => '2030-01-07T09:15']))->assertConflict();
        $this->postJson($base, array_replace($datos, ['clave_solicitud' => Str::uuid()->toString(), 'inicio' => '2030-01-07T09:15']))->assertConflict();
        $this->getJson($base.'/disponibilidad?'.http_build_query($datos))->assertOk()->assertJsonMissing(['2030-01-07T09:00']);
        $this->postJson($base, array_replace($datos, ['clave_solicitud' => Str::uuid()->toString(), 'inicio' => '2030-01-07T09:45']))->assertCreated();
        $servicio->update(['precio' => '700.00', 'duracion_minutos' => 60]);
        $this->putJson($base.'/'.$id, array_replace($datos, ['inicio' => '2030-01-07T11:00']))
            ->assertOk()->assertJsonPath('data.detalles.0.precio', '350.00')->assertJsonPath('data.detalles.0.duracion_minutos', 45);
        $this->assertDatabaseCount('detalles_reservacion', 3);
        $this->getJson($base.'?desde=2030-01-07&hasta=2030-01-07&estado=pendiente&per_page=20')
            ->assertOk()->assertJsonPath('meta.total', 2)->assertJsonPath('meta.per_page', 20);
    }

    public function test_online_identity_ownership_roles_and_blocked_hours(): void
    {
        [$admin, $cliente, $empleado, $servicio] = $this->recursos();
        $this->actingAs($admin);
        $this->configurar($empleado, $servicio);
        $this->post('/admin/empleados/'.$empleado->id.'/agenda/ausencias', [
            'inicio' => '2030-01-07T10:00', 'fin' => '2030-01-07T11:00', 'motivo' => 'Privado',
        ])->assertRedirect();
        $usuario = User::factory()->create(['role' => UserRole::Cliente]);
        $recepcion = User::factory()->create(['role' => UserRole::RecepcionistaCajero]);
        $trabajador = User::factory()->create(['role' => UserRole::Empleado]);
        $empleado->user_id = $trabajador->id;
        $empleado->save();

        $this->actingAs($usuario);
        $this->get('/admin/reservaciones')->assertForbidden();
        $this->get('/reservar')->assertOk()->assertSee('Teléfono de contacto');
        $datos = $this->datos($cliente, $empleado, $servicio) + ['telefono' => '+504 9876-5432'];
        $this->getJson('/reservar/disponibilidad?'.http_build_query($datos))->assertOk()->assertJsonMissing(['2030-01-07T10:00']);
        $this->post('/reservar', $datos)->assertRedirect('/mis-reservaciones');
        $cita = Reservacion::sole();
        $this->assertSame($usuario->id, $cita->created_by);
        $this->assertSame($usuario->id, $cita->cliente->user_id);
        $this->assertNotEquals($cliente->id, $cita->cliente_id);
        $this->get('/mis-reservaciones')->assertOk()->assertSee('Mi cita')->assertDontSee($cita->referencia());
        $this->get('/mis-reservaciones')->assertSee('Próximas citas')->assertSee('Buscar')
            ->assertDontSee('Por página')->assertDontSee('Origen')->assertDontSee('Número de cita');
        foreach ([$servicio->nombre, $empleado->nombre] as $texto) {
            $this->get('/mis-reservaciones?'.http_build_query(['q' => $texto]))
                ->assertOk()->assertSee($servicio->nombre)->assertSee($empleado->nombre);
        }
        $this->get('/mis-reservaciones?vista=historial')->assertDontSee('Mi cita');
        $this->get('/mis-reservaciones?vista=todas&q=sincoincidencias')->assertSee('No encontramos coincidencias');
        $otro = User::factory()->create(['role' => UserRole::Cliente]);
        $this->actingAs($otro)->get('/mis-reservaciones/'.$cita->id)->assertForbidden();
        $this->actingAs($trabajador)->get('/admin/reservaciones/'.$cita->id)->assertOk()->assertDontSee($usuario->name);
        $this->actingAs($recepcion)->get('/admin/reservaciones/papelera')->assertForbidden();
        $this->post('/admin/empleados/'.$empleado->id.'/agenda/horarios', [])->assertForbidden();
        $this->bearer($recepcion, ['reservaciones:leer']);
        $this->postJson('/api/v1/reservaciones', $datos)->assertForbidden();
    }

    public function test_desde_cotizador_hasta_cancelacion_de_cliente_nuevo(): void
    {
        [$admin, $cliente, $empleado, $servicio] = $this->recursos();
        $this->actingAs($admin);
        $this->configurar($empleado, $servicio);
        Auth::forgetGuards();
        $consulta = '?'.http_build_query(['servicios' => [$servicio->id]]);
        $this->get('/cotizador'.$consulta)->assertRedirect('/login');
        $this->get('/reservar'.$consulta)->assertRedirect('/login');
        $clave = Str::random(24);
        $this->post('/registro', [
            'nombre' => 'Elena Díaz', 'email' => 'elena@example.test', 'telefono' => '98765432',
            'password' => $clave, 'password_confirmation' => $clave,
        ])->assertRedirect('/reservar'.$consulta);
        $this->get('/reservar'.$consulta)->assertOk()->assertSee('Profesional para '.$servicio->nombre);
        $datos = $this->datos($cliente, $empleado, $servicio);
        unset($datos['cliente_id']);
        $this->post('/reservar', $datos)->assertRedirect('/mis-reservaciones');
        $cita = Reservacion::sole();
        $this->assertSame(Auth::id(), $cita->cliente->user_id);
        $this->get('/mi-cuenta')->assertOk()->assertSee('Tu próxima cita');
        $this->get('/mi-perfil')->assertOk()->assertDontSee('Tu próxima cita')->assertSee('Datos personales');
        $this->get('/mis-reservaciones/'.$cita->id)->assertOk()->assertSee('Servicios de tu cita')
            ->assertSee('Pendiente de confirmación')->assertSee($servicio->nombre)->assertDontSee($cita->referencia());
        $this->post('/mis-reservaciones/'.$cita->id.'/cancelar')->assertRedirect();
        $this->get('/mis-reservaciones?vista=historial')->assertSee($servicio->nombre)->assertDontSee('Canceladas');
        $this->get('/mi-cuenta')->assertDontSee('Tu próxima cita');
        $this->get('/mis-reservaciones')->assertDontSee('Mi cita');
        $this->assertSame('cancelada', $cita->fresh()->estado);
    }

    public function test_multiple_services_block_agenda_changes_and_preserve_order(): void
    {
        [$admin, $cliente, $empleado, $servicio] = $this->recursos();
        $this->configurar($empleado, $servicio);
        $segundo = Servicio::factory()->create(['duracion_minutos' => 30, 'precio' => '200.00']);
        $empleado->servicios()->attach($segundo);

        $datos = $this->datos($cliente, $empleado, $servicio);
        $datos['detalles'][] = ['servicio_id' => $segundo->id, 'empleado_id' => $empleado->id];
        $this->post('/admin/reservaciones', $datos)->assertRedirect('/admin/reservaciones');
        $cita = Reservacion::sole();
        $this->assertSame('2030-01-07 16:15:00', $cita->fin_at->toDateTimeString());
        $this->assertSame([1, 2], $cita->detalles()->orderBy('orden')->pluck('orden')->all());
        $ruta = '/admin/empleados/'.$empleado->id.'/agenda';
        $turno = $empleado->horarios()->sole();
        $this->putJson($ruta.'/horarios/'.$turno->id, ['dia_semana' => 1, 'hora_inicio' => '10:00', 'hora_fin' => '16:00'])->assertUnprocessable();
        $this->putJson($ruta.'/horarios/'.$turno->id, ['dia_semana' => 1, 'hora_inicio' => '07:00', 'hora_fin' => '16:00'])->assertUnprocessable();
        $this->postJson($ruta.'/horarios', ['dia_semana' => 7, 'hora_inicio' => '08:00', 'hora_fin' => '10:00'])->assertUnprocessable();
        $this->put($ruta.'/horarios/'.$turno->id, ['dia_semana' => 1, 'hora_inicio' => '08:00', 'hora_fin' => '15:00'])->assertRedirect();
        $this->assertSame('15:00:00', $turno->fresh()->hora_fin);
        $this->putJson($ruta.'/servicios', ['servicios' => [$segundo->id]])->assertUnprocessable();
        $this->postJson($ruta.'/ausencias', ['inicio' => '2030-01-07T10:00', 'fin' => '2030-01-07T11:00'])->assertUnprocessable();
        $this->bearer($admin, ['empleados:administrar', 'servicios:administrar']);
        $this->deleteJson('/api/v1/empleados/'.$empleado->id)->assertConflict();
        $this->deleteJson('/api/v1/servicios/'.$servicio->id)->assertConflict();
    }

    public function test_staff_links_existing_client_only_after_verification(): void
    {
        [$admin, $cliente, $empleado, $servicio] = $this->recursos();
        $this->configurar($empleado, $servicio);
        $cuenta = User::factory()->create(['email' => $cliente->correo_contacto, 'role' => UserRole::Cliente]);
        $datos = $this->datos($cliente, $empleado, $servicio) + ['telefono' => '+504 9876-5432'];
        $this->actingAs($cuenta)->post('/reservar', $datos)->assertSessionHasErrors('telefono');
        $ruta = '/admin/clientes/'.$cliente->id.'/vincular-reservaciones';
        $this->patch($ruta, ['correo' => $cuenta->email, 'titularidad_confirmada' => 1])->assertForbidden();
        $this->actingAs($admin)->patch($ruta, ['correo' => $cuenta->email])->assertSessionHasErrors('titularidad_confirmada');
        $this->patch($ruta, ['correo' => $cuenta->email, 'titularidad_confirmada' => 1])->assertRedirect();
        $this->assertSame($cuenta->id, $cliente->fresh()->user_id);
        $this->actingAs($cuenta)->post('/reservar', $datos)->assertRedirect('/mis-reservaciones');
        $this->assertSame($cliente->id, Reservacion::sole()->cliente_id);
    }

    public function test_demo_seeder_is_audited_and_repeatable(): void
    {
        $admin = User::factory()->create(['email' => 'admin@glamora.test', 'role' => UserRole::Administrador]);
        $this->actingAs($admin);
        $this->seed(ClienteDemoSeeder::class);
        $empleado = Empleado::factory()->create(['correo_contacto' => 'glamora-empleado-demo-01@example.test']);
        $servicio = Servicio::factory()->create(['nombre' => 'Corte femenino', 'categoria' => 'Cabello']);
        config(['reservaciones.horario_salon' => [1 => [['08:00', '16:00']], 7 => []]]);
        $this->seed(AgendaEmpleadoDemoSeeder::class);
        $this->seed(AgendaEmpleadoDemoSeeder::class);
        $this->assertSame([$servicio->id], $empleado->servicios()->pluck('servicios.id')->all());
        $this->assertSame($admin->id, $empleado->horarios()->sole()->created_by);
        $this->seed(ReservacionDemoSeeder::class);
        $this->seed(ReservacionDemoSeeder::class);
        $this->assertDatabaseCount('reservaciones', 20);
        $this->assertDatabaseCount('detalles_reservacion', 20);
        $this->assertSame([$admin->id], Reservacion::distinct()->pluck('created_by')->all());
    }

    private function recursos(): array
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin);
        return [$admin, Cliente::factory()->create(), Empleado::factory()->create(), Servicio::factory()->create()];
    }

    private function configurar(Empleado $empleado, Servicio $servicio): void
    {
        config(['reservaciones.horario_salon' => [1 => [['08:00', '16:00']]]]);
        $ruta = '/admin/empleados/'.$empleado->id.'/agenda';
        $this->put($ruta.'/servicios', ['servicios' => [$servicio->id]])->assertRedirect()->assertSessionHasNoErrors();
        $this->post($ruta.'/horarios', ['dia_semana' => 1, 'hora_inicio' => '08:00', 'hora_fin' => '16:00'])
            ->assertRedirect()->assertSessionHasNoErrors();
    }

    private function datos(Cliente $cliente, Empleado $empleado, Servicio $servicio): array
    {
        return ['cliente_id' => $cliente->id, 'inicio' => '2030-01-07T09:00', 'clave_solicitud' => Str::uuid()->toString(),
            'detalles' => [['servicio_id' => $servicio->id, 'empleado_id' => $empleado->id]]];
    }

    private function bearer(User $usuario, array $capacidades): void
    {
        $token = $usuario->createToken('reservaciones-prueba', $capacidades)->plainTextToken;
        Auth::forgetGuards();
        Auth::shouldUse('web');
        $this->withToken($token);
    }
}
