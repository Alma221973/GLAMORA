<?php

namespace Tests\Feature\Nominas;

use App\Enums\UserRole;
use App\Models\CondicionSalarial;
use App\Models\Empleado;
use App\Models\Nomina;
use App\Models\PeriodoNomina;
use App\Models\User;
use Database\Seeders\EmpleadoDemoSeeder;
use Database\Seeders\NominaDemoSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class NominaModuloTest extends TestCase
{
    private const API = '/api/v1/nominas';

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        foreach (glob(database_path('migrations/*.php')) as $archivo) {
            (require $archivo)->up();
        }
    }

    public function test_admin_web_generates_approves_and_pays_with_confidential_pdf(): void
    {
        [$admin, $empleado, $periodo] = $this->recursos();
        $this->get('/admin/nominas')->assertOk()->assertSee('Nóminas');
        $this->get('/admin/nominas/condiciones')->assertOk()->assertSee('Registrar condición salarial');
        $this->get('/admin/nominas/periodos')->assertOk()->assertSee('Abrir período');
        $this->get('/admin/nominas/crear')->assertOk()->assertSee('Base comisionable');
        $this->post('/admin/nominas', $this->datos($empleado, $periodo))->assertRedirect();
        $nomina = Nomina::sole();
        $this->assertSame('6080.00', $nomina->total_neto);
        $this->assertSame($admin->id, $nomina->created_by);
        $ruta = '/admin/nominas/'.$nomina->id;
        $this->get($ruta)->assertOk()->assertSee('L 6080.00');
        $this->get($ruta.'/editar')->assertOk();
        $this->get($ruta.'/comprobante')->assertNotFound();
        $this->post($ruta.'/aprobar')->assertRedirect($ruta);
        $clave = Str::uuid()->toString();
        $this->post($ruta.'/pagar', ['clave_pago' => $clave])->assertRedirect($ruta);
        $primera = $nomina->fresh();
        $this->post($ruta.'/pagar', ['clave_pago' => $clave])->assertRedirect($ruta);
        $this->assertSame($primera->pagado_at->toDateTimeString(), $nomina->fresh()->pagado_at->toDateTimeString());
        $this->assertSame($admin->id, $primera->pagado_por);
        $pdf = $this->get($ruta.'/comprobante')->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('no-store', $pdf->headers->get('Cache-Control'));
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->post('/admin/nominas/periodos/'.$periodo->id.'/cerrar')->assertRedirect();
        $this->assertSame('cerrado', $periodo->fresh()->estado);
    }

    public function test_api_calculates_half_up_and_preserves_salary_snapshot(): void
    {
        [$admin, $empleado, $periodo] = $this->recursos();
        $this->api($admin, ['nominas:administrar']);
        $datos = array_replace($this->datos($empleado, $periodo), [
            'base_comisionable' => '0.05', 'deducciones' => '0.00', 'motivo_deduccion' => null,
        ]);
        $creada = $this->postJson(self::API, $datos)->assertCreated()
            ->assertJsonPath('data.comision', '0.01')->assertJsonPath('data.total_neto', '6000.01');
        $id = $creada->json('data.id');
        $condicion = CondicionSalarial::sole();
        $this->postJson(self::API.'/condiciones/'.$condicion->id.'/nueva-vigencia', [
            'vigente_desde' => '2029-12-30', 'salario_por_periodo' => '7000.00', 'porcentaje_comision' => '20.00',
        ])->assertCreated();
        $this->putJson(self::API.'/'.$id, $datos)->assertOk()->assertJsonPath('data.salario_base', '6000.00');
        $this->getJson(self::API.'?per_page=20&estado=borrador&q='.urlencode($empleado->nombre))
            ->assertOk()->assertJsonPath('total', 1)->assertJsonPath('per_page', 20);
        $this->putJson(self::API.'/'.$id, array_replace($datos, ['deducciones' => '2.00']))
            ->assertUnprocessable()->assertJsonValidationErrors('motivo_deduccion');
        $this->putJson(self::API.'/'.$id, array_replace($datos, ['deducciones' => '9999.00', 'motivo_deduccion' => 'Prueba']))
            ->assertUnprocessable()->assertJsonValidationErrors('deducciones');
        $this->assertDatabaseCount('condiciones_salariales', 2);
    }

    public function test_conflicts_permanent_history_and_mismatched_payment_keys(): void
    {
        [$admin, $empleado, $periodo] = $this->recursos();
        $this->api($admin, ['nominas:administrar']);
        $datos = $this->datos($empleado, $periodo);
        $this->postJson(self::API, $datos)->assertCreated();
        $this->postJson(self::API, $datos)->assertConflict();
        $otro = PeriodoNomina::factory()->create(['fecha_inicio' => '2030-01-31', 'fecha_fin' => '2030-02-14']);
        $this->postJson(self::API, array_replace($datos, ['periodo_nomina_id' => $otro->id]))
            ->assertUnprocessable()->assertJsonValidationErrors('periodo_nomina_id');
        $nomina = Nomina::sole();
        $url = self::API.'/'.$nomina->id;
        $this->postJson(self::API.'/periodos/'.$periodo->id.'/cerrar')->assertConflict();
        $this->postJson($url.'/pagar', ['clave_pago' => Str::uuid()->toString()])->assertConflict();
        $this->postJson($url.'/aprobar')->assertOk();
        $this->putJson($url, $datos)->assertConflict();
        $clave = Str::uuid()->toString();
        $this->postJson($url.'/pagar', ['clave_pago' => $clave])->assertOk()->assertJsonPath('data.estado', 'pagada');
        $this->postJson($url.'/pagar', ['clave_pago' => $clave])->assertOk();
        $this->postJson($url.'/pagar', ['clave_pago' => Str::uuid()->toString()])->assertConflict();
        $this->postJson($url.'/anular')->assertConflict();
        $this->deleteJson($url)->assertConflict();
        $this->assertDatabaseCount('nominas', 1);
    }

    public function test_draft_trash_and_zero_net_transition(): void
    {
        [$admin, $empleado, $periodo] = $this->recursos();
        $this->api($admin, ['nominas:administrar']);
        $datos = array_replace($this->datos($empleado, $periodo), ['deducciones' => '6180.00']);
        $this->postJson(self::API, $datos)->assertCreated()->assertJsonPath('data.total_neto', '0.00');
        $nomina = Nomina::sole();
        $ruta = self::API.'/'.$nomina->id;
        $this->deleteJson($ruta)->assertNoContent();
        $this->assertSoftDeleted($nomina);
        $this->postJson(self::API, $datos)->assertConflict();
        $this->postJson(self::API.'/papelera/'.$nomina->id.'/restaurar')->assertNoContent();
        $this->postJson($ruta.'/aprobar')->assertOk();
        $this->postJson($ruta.'/pagar', ['clave_pago' => Str::uuid()->toString()])->assertConflict();
        $this->postJson($ruta.'/sin-saldo')->assertOk()->assertJsonPath('data.estado', 'sin_saldo');
        $this->assertNull($nomina->fresh()->pagado_at);
    }

    public function test_role_and_capability_both_required_and_directory_hides_salary(): void
    {
        [$admin, $empleado, $periodo] = $this->recursos();
        $this->post('/admin/nominas', $this->datos($empleado, $periodo))->assertRedirect();
        $nomina = Nomina::sole();
        foreach ([UserRole::RecepcionistaCajero, UserRole::Empleado, UserRole::Cliente] as $rol) {
            $usuario = User::factory()->create(['role' => $rol]);
            $this->actingAs($usuario, 'web')->get('/admin/nominas')->assertForbidden();
            $this->get('/admin/nominas/'.$nomina->id.'/comprobante')->assertForbidden();
            $this->api($usuario, ['nominas:administrar', 'empleados:leer']);
            $this->getJson(self::API)->assertForbidden();
            $this->getJson(self::API.'/9999')->assertForbidden();
            if ($rol === UserRole::RecepcionistaCajero) {
                $this->getJson('/api/v1/empleados/'.$empleado->id)->assertOk()
                    ->assertJsonMissingPath('data.salario_por_periodo')->assertJsonMissingPath('data.total_neto');
            }
        }
        $this->api($admin, ['profile:read']);
        $this->getJson(self::API)->assertForbidden();
        $this->getJson(self::API.'/9999')->assertForbidden();
    }

    public function test_future_vigencias_and_empty_periods_can_be_archived_and_restored(): void
    {
        [$admin, $empleado, $periodo] = $this->recursos();
        $this->api($admin, ['nominas:administrar']);
        $datos = [
            'empleado_id' => $empleado->id, 'vigente_desde' => now('America/Tegucigalpa')->addYears(10)->toDateString(),
            'salario_por_periodo' => '6250.00', 'porcentaje_comision' => '5.25',
        ];
        $id = $this->postJson(self::API.'/condiciones', $datos)->assertCreated()->json('data.id');
        $this->postJson(self::API.'/condiciones', $datos)->assertConflict();
        $this->deleteJson(self::API.'/condiciones/'.$id)->assertNoContent();
        $this->postJson(self::API.'/condiciones/'.$id.'/restaurar')->assertNoContent();
        $this->getJson(self::API.'/condiciones/'.$id)->assertOk()->assertJsonPath('data.salario_por_periodo', '6250.00');
        $this->deleteJson(self::API.'/periodos/'.$periodo->id)->assertNoContent();
        $this->postJson(self::API.'/periodos/'.$periodo->id.'/restaurar')->assertNoContent();
        $this->getJson(self::API.'/periodos/'.$periodo->id)->assertOk()->assertJsonPath('data.estado', 'abierto');
        $this->postJson(self::API.'/periodos', ['fecha_inicio' => '2031-02-01', 'fecha_fin' => '2031-01-01'])
            ->assertUnprocessable()->assertJsonValidationErrors('fecha_fin');
    }

    public function test_demo_seeder_creates_twenty_four_drafts_without_payments_or_duplicates(): void
    {
        $admin = User::factory()->create(['email' => 'admin@glamora.test', 'role' => UserRole::Administrador]);
        $this->actingAs($admin);
        $this->seed(EmpleadoDemoSeeder::class);
        $this->seed(NominaDemoSeeder::class);
        $this->seed(NominaDemoSeeder::class);
        $this->assertDatabaseCount('periodos_nomina', 2);
        $this->assertDatabaseCount('condiciones_salariales', 12);
        $this->assertDatabaseCount('nominas', 24);
        $this->assertDatabaseCount('pagos', 0);
        $this->assertSame(24, Nomina::where('estado', 'borrador')->whereNull('pagado_at')->count());
    }

    private function recursos(): array
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin);
        $empleado = Empleado::factory()->create();
        $periodo = PeriodoNomina::factory()->create();
        CondicionSalarial::factory()->create(['empleado_id' => $empleado->id, 'vigente_desde' => '2029-12-01']);

        return [$admin, $empleado, $periodo];
    }

    private function datos(Empleado $empleado, PeriodoNomina $periodo): array
    {
        return ['empleado_id' => $empleado->id, 'periodo_nomina_id' => $periodo->id,
            'base_comisionable' => '1800.00', 'deducciones' => '100.00', 'motivo_deduccion' => 'Deducción ficticia'];
    }

    private function api(User $usuario, array $capacidades): void
    {
        $token = $usuario->createToken('nominas', $capacidades)->plainTextToken;
        Auth::forgetGuards();
        Auth::shouldUse('web');
        $this->withToken($token);
    }
}
