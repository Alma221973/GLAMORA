<?php

namespace Tests\Feature\Fidelidad;

use App\Actions\GestionarComercio;
use App\Enums\UserRole;
use App\Models\Cliente;
use App\Models\DetalleReservacion;
use App\Models\Empleado;
use App\Models\MovimientoFidelidad;
use App\Models\Reservacion;
use App\Models\Servicio;
use App\Models\User;
use App\Models\UsoBeneficioCumpleanos;
use App\Models\ValoracionServicio;
use App\Models\Venta;
use Database\Seeders\FidelidadDemoSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class FidelidadTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        foreach (glob(database_path('migrations/*.php')) as $archivo) {
            (require $archivo)->up();
        }
        $this->travelTo(now('UTC')->setDate(2030, 12, 1)->setTime(6, 0));
        config(['fidelidad.activacion_utc' => '2030-12-01 06:00:00']);
    }

    public function test_points_award_only_on_paid_sales_and_keep_debt_after_annulment(): void
    {
        [$admin,$cuenta,$cliente] = $this->recursos();
        $servicio = Servicio::factory()->create(['precio' => '1099.99']);
        $g = app(GestionarComercio::class);
        $datos = ['cliente_id' => $cliente->id, 'clave_solicitud' => Str::uuid()->toString(),
            'items' => [['tipo' => 'servicio', 'id' => $servicio->id, 'cantidad' => 1]]];
        $borrador = $g->borrador($datos);
        $this->assertDatabaseCount('movimientos_fidelidad', 0);
        $clave = Str::uuid()->toString();
        $pagos = [['metodo' => 'efectivo', 'monto' => '1099.99']];
        $venta = $g->cobrar($borrador->id, false, $clave, $pagos);
        $g->cobrar($borrador->id, false, $clave, $pagos);
        $this->assertSame(10, MovimientoFidelidad::sole()->puntos);
        $ruta = '/admin/ventas/'.$venta->id.'/beneficios';
        $this->get($ruta)->assertOk()->assertSee('Confirmar canje');
        $this->post($ruta.'/canjear', ['beneficio' => 'cortesia-express'])->assertSessionHasNoErrors();
        $this->post($ruta.'/canjear', ['beneficio' => 'cortesia-express'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('movimientos_fidelidad', 2);
        $g->anular($venta->id, 'Prueba', false);
        $this->actingAs($cuenta)->get('/mi-fidelidad')->assertOk()->assertSee('10 puntos por compensar');
        $this->api($cuenta, ['fidelidad:propia']);
        $this->getJson('/api/v1/fidelidad')->assertOk()->assertJsonPath('saldo.historico', -10)
            ->assertJsonPath('saldo.disponible', 0)->assertJsonPath('saldo.acumulado', 10)
            ->assertJsonMissingPath('fecha_nacimiento');
        $this->api($admin, ['fidelidad:caja']);
        $this->postJson('/api/v1/ventas/'.$venta->id.'/beneficios/compensar', ['cortesia_no_entregada' => true])->assertOk();
        $this->postJson('/api/v1/ventas/'.$venta->id.'/beneficios/compensar', ['cortesia_no_entregada' => true])->assertOk();
        $this->assertSame(0, (int) MovimientoFidelidad::sum('puntos'));
        $this->assertDatabaseCount('movimientos_fidelidad', 4);
        config(['fidelidad.activacion_utc' => '2030-12-02 00:00:00']);
        $this->actingAs($admin, 'web');
        $this->ventaCobrada($cliente);
        $this->assertDatabaseCount('movimientos_fidelidad', 4);
    }

    public function test_birthday_uses_honduras_time_and_keeps_annual_limit_after_annulment(): void
    {
        [$admin,$cuenta,$cliente] = $this->recursos();
        config(['fidelidad.activacion_utc' => '2030-11-01 00:00:00']);
        $this->travelTo(now('UTC')->setTime(5, 59));
        $venta = $this->ventaCobrada($cliente);
        $this->api($admin, ['fidelidad:caja']);
        $url = '/api/v1/ventas/'.$venta->id.'/beneficios/cumpleanos';
        $this->postJson($url)->assertConflict();
        $this->travelTo(now('UTC')->setTime(6, 0));
        $this->postJson($url)->assertOk();
        $this->postJson($url)->assertOk();
        $this->assertDatabaseCount('usos_beneficio_cumpleanos', 1);
        $this->actingAs($admin, 'web');
        app(GestionarComercio::class)->anular($venta->id, 'Prueba', false);
        $this->assertSame('anulado', UsoBeneficioCumpleanos::sole()->estado);
        $otra = $this->ventaCobrada($cliente);
        $this->api($admin, ['fidelidad:caja']);
        $this->postJson('/api/v1/ventas/'.$otra->id.'/beneficios/cumpleanos')->assertConflict();
        $this->actingAs($cuenta, 'web')->get('/mi-fidelidad')->assertOk()->assertSee('¡Feliz cumpleaños');
    }

    public function test_reviews_ownership_moderation_and_public_aggregates(): void
    {
        [$admin,$cuenta,$cliente] = $this->recursos();
        [$cita,$servicio] = $this->cita($cliente);
        $otra = Servicio::factory()->create();
        $datos = ['reservacion_id' => $cita->id, 'servicio_id' => $servicio->id, 'estrellas' => 5, 'comentario' => 'Comentario privado de prueba'];
        $this->actingAs($cuenta)->get('/mi-fidelidad')->assertOk()->assertSee('Mis beneficios')->assertSee('Mis reservaciones');
        $this->get('/mis-reservaciones?vista=valorar')->assertOk()->assertSee('Valorar '.$servicio->nombre);
        $this->api($cuenta, ['fidelidad:propia']);
        $this->postJson('/api/v1/valoraciones', array_replace($datos, ['servicio_id' => $otra->id]))->assertUnprocessable();
        $this->postJson('/api/v1/valoraciones', array_replace($datos, ['estrellas' => 6]))->assertUnprocessable();
        $this->postJson('/api/v1/valoraciones', $datos)->assertCreated();
        $this->postJson('/api/v1/valoraciones', $datos)->assertConflict();
        $this->actingAs($cuenta, 'web')->get('/mis-reservaciones?vista=valorar')
            ->assertOk()->assertSee('Valoración')->assertSee('Estás al día')->assertDontSee('Enviar valoración')
            ->assertDontSee('★★★★★');
        $this->get('/mis-reservaciones?vista=historial')->assertSee('★★★★★')->assertDontSee('Pendiente');
        $this->api($cuenta, ['fidelidad:propia']);
        $v = ValoracionServicio::sole();
        $this->patchJson('/api/v1/valoraciones/'.$v->id, ['estado' => 'publicada'])->assertForbidden();
        $this->api($admin, ['fidelidad:administrar']);
        $this->patchJson('/api/v1/valoraciones/'.$v->id, ['estado' => 'oculta'])->assertUnprocessable();
        $this->patchJson('/api/v1/valoraciones/'.$v->id, ['estado' => 'publicada'])->assertOk();
        $this->get('/servicios')->assertOk()->assertSee('5.0 de 5')->assertDontSee($cliente->nombre)->assertDontSee($datos['comentario']);
        $this->patchJson('/api/v1/valoraciones/'.$v->id, ['estado' => 'oculta', 'motivo_moderacion' => 'Prueba'])->assertOk();
        $this->get('/servicios')->assertOk()->assertDontSee('5.0 de 5');
        $this->actingAs($admin, 'web')->get('/admin/fidelidad/valoraciones?filtro=oculta')->assertOk()->assertSee('Motivo actual');
        $otro = User::factory()->create(['role' => UserRole::Cliente]);
        $ficha = Cliente::factory()->make();
        $ficha->user_id = $otro->id;
        $ficha->save();
        $this->api($otro, ['fidelidad:propia']);
        $this->postJson('/api/v1/valoraciones', $datos)->assertNotFound();
        $this->getJson('/api/v1/fidelidad')->assertOk()->assertJsonPath('valoraciones.total', 0);
    }

    public function test_seeder_only_creates_reviews_for_completed_demo_and_is_repeatable(): void
    {
        User::factory()->create(['email' => 'admin@glamora.test', 'role' => UserRole::Administrador]);
        [$admin,$cuenta,$cliente] = $this->recursos();
        $demo = Cliente::factory()->create(['correo_contacto' => 'glamora-demo-01@example.test']);
        $this->cita($demo, '6c47803b-a7d6-4588-b7a2-000000000001');
        $this->cita($cliente);
        $this->seed(FidelidadDemoSeeder::class);
        $this->seed(FidelidadDemoSeeder::class);
        $this->assertDatabaseCount('valoraciones_servicio', 1);
        $this->assertSame('pendiente', ValoracionServicio::sole()->estado);
        $this->assertDatabaseCount('movimientos_fidelidad', 0);
        $this->assertDatabaseCount('ventas', 0);
    }

    public function test_cashier_scope_and_insufficient_points_are_enforced_by_server(): void
    {
        [$admin,$cuenta,$cliente] = $this->recursos();
        $venta = $this->ventaCobrada($cliente);
        $ruta = '/api/v1/ventas/'.$venta->id.'/beneficios';
        $this->api($admin, ['fidelidad:caja']);
        $this->postJson($ruta.'/canjear', ['beneficio' => 'cortesia-express'])->assertConflict();
        $this->assertDatabaseCount('movimientos_fidelidad', 1);
        $caja = User::factory()->create(['role' => UserRole::RecepcionistaCajero]);
        $this->api($caja, ['fidelidad:caja', 'fidelidad:administrar']);
        $this->getJson($ruta)->assertForbidden();
        $this->getJson('/api/v1/fidelidad/historial')->assertForbidden();
        $this->api($cuenta, ['fidelidad:propia', 'fidelidad:caja']);
        $this->postJson($ruta.'/cumpleanos')->assertForbidden();
    }

    private function recursos(): array
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $cuenta = User::factory()->create(['role' => UserRole::Cliente]);
        $this->actingAs($admin);
        $cliente = Cliente::factory()->make(['fecha_nacimiento' => '1990-12-15']);
        $cliente->user_id = $cuenta->id;
        $cliente->save();

        return [$admin, $cuenta, $cliente];
    }

    private function ventaCobrada(Cliente $cliente): Venta
    {
        $servicio = Servicio::factory()->create(['precio' => '200.00']);
        $g = app(GestionarComercio::class);
        $venta = $g->borrador(['cliente_id' => $cliente->id, 'clave_solicitud' => Str::uuid()->toString(),
            'items' => [['tipo' => 'servicio', 'id' => $servicio->id, 'cantidad' => 1]]]);

        return $g->cobrar($venta->id, false, Str::uuid()->toString(), [['metodo' => 'efectivo', 'monto' => '200.00']]);
    }

    private function cita(Cliente $cliente, ?string $clave = null): array
    {
        $empleado = Empleado::factory()->create();
        $servicio = Servicio::factory()->create();
        $cita = (new Reservacion)->forceFill(['cliente_id' => $cliente->id, 'estado' => 'completada', 'origen' => 'presencial',
            'inicio_at' => now()->subDay(), 'fin_at' => now()->subDay()->addMinutes(45), 'clave_solicitud' => $clave ?? Str::uuid()->toString(), 'huella_solicitud' => 'prueba']);
        $cita->saveOrFail();
        (new DetalleReservacion)->forceFill(['reservacion_id' => $cita->id, 'servicio_id' => $servicio->id, 'empleado_id' => $empleado->id,
            'orden' => 1, 'inicio_at' => $cita->inicio_at, 'fin_at' => $cita->fin_at, 'precio_acordado' => '350.00', 'duracion_minutos' => 45])->saveOrFail();

        return [$cita, $servicio];
    }

    private function api(User $usuario,array $capacidades): void
    {
        $token = $usuario->createToken('fidelidad',$capacidades)->plainTextToken;
        Auth::forgetGuards();
        Auth::shouldUse('web');
        $this->withToken($token);
    }
}
