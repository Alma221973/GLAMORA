<?php

namespace Tests\Feature\Clientes;

use App\Enums\UserRole;
use App\Http\Requests\GuardarClienteRequest;
use App\Models\Cliente;
use App\Models\User;
use Database\Seeders\ClienteDemoSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Tests\TestCase;

class ClienteModuloTest extends TestCase
{
    private const API = '/api/v1/clientes';

    protected function setUp(): void
    {
        parent::setUp();
        $connection = DB::connection();
        $this->assertSame('sqlite', $connection->getDriverName());
        $this->assertSame(':memory:', $connection->getDatabaseName());

        foreach ([
            '0001_01_01_000000_create_users_table.php',
            '2026_12_11_051346_create_personal_access_tokens_table.php',
            '2026_12_11_232358_create_clientes_table.php',
            '2026_12_12_002052_make_telefono_required_on_clientes_table.php',
        ] as $archivo) {
            (require database_path('migrations/'.$archivo))->up();
        }
    }

    public function test_admin_api_crud_trash_and_restore_preserve_audit_fields(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $recepcion = User::factory()->create(['role' => UserRole::RecepcionistaCajero]);
        $tokenAdmin = $this->token($admin, ['clientes:leer', 'clientes:escribir', 'clientes:administrar']);
        $tokenRecepcion = $this->token($recepcion, ['clientes:leer', 'clientes:escribir']);

        $id = $this->postJson(self::API, [
            'nombre' => 'Ana Núñez', 'telefono' => '+504 2234-5678', 'correo_contacto' => 'ana@example.test',
            'fecha_nacimiento' => '1992-02-29', 'created_by' => $recepcion->id, 'user_id' => $recepcion->id,
        ], $this->bearer($tokenAdmin))->assertCreated()->assertJsonPath('data.nombre', 'Ana Núñez')
            ->assertJsonMissingPath('data.created_by')->assertJsonMissingPath('data.user_id')->json('data.id');
        $ruta = self::API.'/'.$id;

        $this->getJson($ruta, $this->bearer($tokenRecepcion))->assertOk()->assertJsonPath('data.fecha_nacimiento', '1992-02-29');
        $this->putJson($ruta, ['nombre' => 'Ana Reyes', 'telefono' => '2234-5678', 'updated_by' => $admin->id], $this->bearer($tokenRecepcion))
            ->assertOk()->assertJsonPath('data.nombre', 'Ana Reyes');
        $this->deleteJson($ruta, [], $this->bearer($tokenAdmin))->assertNoContent();
        $this->assertSoftDeleted('clientes', ['id' => $id, 'created_by' => $admin->id, 'updated_by' => $recepcion->id, 'deleted_by' => $admin->id, 'user_id' => null]);
        $this->getJson($ruta, $this->bearer($tokenAdmin))->assertNotFound();
        $this->getJson(self::API, $this->bearer($tokenAdmin))->assertJsonCount(0, 'data');
        $this->getJson(self::API.'/papelera?q=Reyes', $this->bearer($tokenAdmin))->assertOk()->assertJsonPath('data.0.id', $id);
        $this->postJson($ruta.'/restaurar', [], $this->bearer($tokenAdmin))->assertOk()->assertJsonPath('data.deleted_at', null);
        $this->postJson($ruta.'/restaurar', [], $this->bearer($tokenAdmin))->assertNotFound();
        $this->assertDatabaseHas('clientes', ['id' => $id, 'created_by' => $admin->id, 'updated_by' => $admin->id, 'deleted_by' => null, 'deleted_at' => null]);
        $this->getJson(self::API.'/papelera', $this->bearer($tokenAdmin))->assertJsonCount(0, 'data');
    }

    public function test_api_login_issues_role_specific_capabilities_and_policies_still_apply(): void
    {
        $this->getJson(self::API)->assertUnauthorized();
        $password = Str::random(24);

        foreach ([
            [UserRole::Administrador, ['clientes:leer', 'clientes:escribir', 'clientes:administrar'], 200],
            [UserRole::RecepcionistaCajero, ['clientes:leer', 'clientes:escribir'], 200],
            [UserRole::Empleado, [], 403],
            [UserRole::Cliente, [], 403],
        ] as [$rol, $capacidades, $estado]) {
            $usuario = User::factory()->create(['role' => $rol, 'password' => $password]);
            $token = $this->postJson('/api/v1/login', ['email' => $usuario->email, 'password' => $password])
                ->assertOk()->json('access_token');

            $capacidadesEmitidas = $usuario->tokens()->sole()->abilities;
            $this->assertSame(['profile:read', 'token:revoke', ...$capacidades], array_values(array_filter(
                $capacidadesEmitidas, fn (string $capacidad): bool => in_array($capacidad, ['profile:read', 'token:revoke'], true)
                    || str_starts_with($capacidad, 'clientes:'),
            )));
            $this->getJson(self::API, $this->bearer($token))->assertStatus($estado);

            if ($rol !== UserRole::Administrador) {
                $this->getJson(self::API.'/papelera', $this->bearer($token))->assertForbidden();
                $this->postJson(self::API.'/1/restaurar', [], $this->bearer($token))->assertForbidden();
            }
        }

        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin);
        $cliente = Cliente::factory()->create();
        $sinCapacidad = $this->token($admin, ['profile:read']);
        $this->getJson(self::API, $this->bearer($sinCapacidad))->assertForbidden();

        $recepcion = User::factory()->create(['role' => UserRole::RecepcionistaCajero]);
        $amplio = $this->token($recepcion, ['*']);
        $this->deleteJson(self::API.'/'.$cliente->id, [], $this->bearer($amplio))->assertForbidden();
        $this->getJson(self::API.'/papelera', $this->bearer($amplio))->assertForbidden();
        $this->postJson(self::API.'/'.$cliente->id.'/restaurar', [], $this->bearer($amplio))->assertForbidden();

        $empleado = User::factory()->create(['role' => UserRole::Empleado]);
        $tokenEmpleado = $this->token($empleado, ['*']);
        $this->postJson(self::API, ['nombre' => 'Ana Reyes', 'telefono' => '2234-5678'], $this->bearer($tokenEmpleado))->assertForbidden();
        $this->assertDatabaseCount('clientes', 1);
    }

    public function test_api_uses_shared_validation_filters_and_pagination(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin);
        Cliente::factory()->count(21)->create(['nombre' => 'Ana Flores', 'created_at' => '2026-05-04 12:00:00']);
        Cliente::factory()->create(['nombre' => 'Ana Temprana', 'created_at' => '2026-05-01 12:00:00']);
        $cliente = Cliente::firstOrFail();
        $token = $this->token($admin, ['clientes:leer', 'clientes:escribir']);
        $url = self::API.'?q=FLORES&per_page=20&fecha_desde=2026-05-04&fecha_hasta=2026-05-04';

        $primera = $this->getJson($url, $this->bearer($token))
            ->assertOk()->assertJsonPath('meta.total', 21)->assertJsonCount(20, 'data');
        $siguiente = $primera->json('links.next');
        $this->assertStringContainsString('fecha_hasta=2026-05-04', $siguiente);
        $this->getJson($siguiente, $this->bearer($token))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.current_page', 2);
        $this->getJson(self::API.'?fecha_desde=2026-05-05&fecha_hasta=2026-05-04&per_page=100', $this->bearer($token))
            ->assertUnprocessable()->assertJsonValidationErrors(['fecha_hasta', 'per_page']);

        $datos = ['nombre' => 'Ana 7', 'telefono' => 'abc', 'correo_contacto' => 'no-es-correo', 'fecha_nacimiento' => now()->addDay()->toDateString()];
        $campos = array_keys($datos);
        $this->postJson(self::API, $datos, $this->bearer($token))->assertUnprocessable()->assertJsonValidationErrors($campos);
        $this->putJson(self::API.'/'.$cliente->id, [], $this->bearer($token))
            ->assertUnprocessable()->assertJsonValidationErrors(['nombre', 'telefono']);
        $this->putJson(self::API.'/'.$cliente->id, $datos, $this->bearer($token))
            ->assertUnprocessable()->assertJsonValidationErrors($campos);
    }

    public function test_web_trash_and_restore_are_admin_only(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $recepcion = User::factory()->create(['role' => UserRole::RecepcionistaCajero]);
        $this->actingAs($admin);
        $cliente = Cliente::factory()->create(['nombre' => 'Ficha archivada']);
        $cliente->delete();

        $this->actingAs($recepcion)->get(route('clientes.papelera'))->assertForbidden();
        $this->post(route('clientes.restaurar', $cliente))->assertForbidden();
        $this->actingAs($admin)->get(route('clientes.papelera', ['q' => 'archivada']))
            ->assertOk()->assertSee('Ficha archivada')->assertSee('Restaurar');
        $this->post(route('clientes.restaurar', $cliente))->assertRedirect(route('clientes.show', $cliente));
        $this->assertDatabaseHas('clientes', ['id' => $cliente->id, 'deleted_at' => null, 'deleted_by' => null, 'updated_by' => $admin->id]);
    }

    public function test_demo_seeder_is_audited_repeatable_and_preserves_existing_rows(): void
    {
        $admin = User::factory()->create(['email' => 'admin@glamora.test', 'role' => UserRole::Administrador]);
        $recepcion = User::factory()->create(['role' => UserRole::RecepcionistaCajero]);
        $this->actingAs($recepcion);
        $real = Cliente::factory()->create(['nombre' => 'Cliente existente', 'correo_contacto' => 'real@example.test']);
        $this->seed(ClienteDemoSeeder::class);
        $this->assertAuthenticatedAs($recepcion, 'web');
        $demo = Cliente::where('correo_contacto', 'glamora-demo-01@example.test')->sole();
        $this->assertSame($admin->id, $demo->created_by);
        $demo->delete();

        $this->seed(ClienteDemoSeeder::class);
        $this->assertDatabaseCount('clientes', 21);
        $this->assertSoftDeleted($demo);
        $this->assertDatabaseHas('clientes', ['id' => $real->id, 'nombre' => 'Cliente existente', 'created_by' => $recepcion->id]);

        foreach (Cliente::withTrashed()->where('created_by', $admin->id)->get() as $cliente) {
            $datos = $cliente->only(['nombre', 'telefono', 'correo_contacto']);
            $datos['fecha_nacimiento'] = $cliente->fecha_nacimiento->toDateString();
            $this->assertTrue(Validator::make($datos, (new GuardarClienteRequest)->rules())->passes());
        }
    }

    private function token(User $usuario, array $capacidades): string
    {
        return $usuario->createToken('pruebas-clientes', $capacidades)->plainTextToken;
    }

    private function bearer(string $token): array
    {
        Auth::forgetGuards();
        Auth::shouldUse('web');

        return ['Authorization' => 'Bearer '.$token];
    }
}
