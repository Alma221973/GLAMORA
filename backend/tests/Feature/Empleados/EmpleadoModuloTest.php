<?php

namespace Tests\Feature\Empleados;

use App\Enums\UserRole;
use App\Http\Requests\GuardarEmpleadoRequest;
use App\Models\Empleado;
use App\Models\User;
use Database\Seeders\EmpleadoDemoSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Tests\TestCase;

class EmpleadoModuloTest extends TestCase
{
    private const API = '/api/v1/empleados';

    protected function setUp(): void
    {
        parent::setUp();
        $db = DB::connection();
        $this->assertSame('sqlite', $db->getDriverName());
        $this->assertSame(':memory:', $db->getDatabaseName());

        foreach ([
            '0001_01_01_000000_create_users_table.php',
            '2026_12_11_051346_create_personal_access_tokens_table.php',
            '2026_12_12_004244_create_empleados_table.php',
        ] as $archivo) {
            (require database_path('migrations/'.$archivo))->up();
        }
    }

    public function test_admin_web_can_create_edit_delete_and_restore_with_audit(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $otroAdmin = User::factory()->create(['role' => UserRole::Administrador]);
        $cuenta = User::factory()->create(['role' => UserRole::Empleado]);
        $this->actingAs($admin);

        $this->get(route('empleados.create'))->assertOk()->assertSee($cuenta->email);
        $this->post(route('empleados.store'), $this->datos() + ['user_id' => $cuenta->id, 'created_by' => 999])
            ->assertSessionHasNoErrors();
        $empleado = Empleado::sole();
        $this->assertSame($cuenta->id, $empleado->user_id);
        $this->assertSame($admin->id, $empleado->created_by);
        $this->get(route('empleados.index'))->assertOk()->assertSee($empleado->nombre);
        $this->get(route('empleados.show', $empleado))->assertOk()->assertSee($cuenta->email)->assertSee('Confirmar eliminación');
        $this->get(route('empleados.edit', $empleado))->assertOk();

        $this->actingAs($otroAdmin)->put(route('empleados.update', $empleado), array_replace($this->datos(), ['estado' => 'inactivo']))
            ->assertRedirect(route('empleados.show', $empleado));
        $this->actingAs($admin)->delete(route('empleados.destroy', $empleado))->assertRedirect(route('empleados.index'));
        $this->assertSoftDeleted('empleados', ['id' => $empleado->id, 'created_by' => $admin->id, 'updated_by' => $otroAdmin->id, 'deleted_by' => $admin->id]);
        $this->get(route('empleados.show', $empleado))->assertNotFound();
        $this->get(route('empleados.papelera'))->assertOk()->assertSee('Restaurar');
        $this->post(route('empleados.restaurar', $empleado))->assertRedirect(route('empleados.show', $empleado));
        $this->assertDatabaseHas('empleados', ['id' => $empleado->id, 'user_id' => $cuenta->id, 'estado' => 'inactivo', 'deleted_at' => null, 'deleted_by' => null, 'updated_by' => $admin->id]);
    }

    public function test_reception_only_sees_name_and_position_of_active_staff_on_web_and_api(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $recepcion = User::factory()->create(['role' => UserRole::RecepcionistaCajero]);
        $this->actingAs($admin);
        $activo = Empleado::create($this->datos());
        $inactivo = Empleado::create(array_replace($this->datos(), ['nombre' => 'Perfil Inactivo', 'estado' => 'inactivo']));
        $borrado = Empleado::create(array_replace($this->datos(), ['nombre' => 'Perfil Borrado']));
        $borrado->delete();

        $this->actingAs($recepcion);
        $this->get(route('empleados.index'))->assertOk()->assertSee($activo->nombre)
            ->assertDontSee($inactivo->nombre)->assertDontSee($borrado->nombre)->assertDontSee($activo->telefono);
        $this->get(route('empleados.show', $activo))->assertOk()->assertSee($activo->cargo)
            ->assertDontSee($activo->correo_contacto)->assertDontSee($activo->telefono)->assertDontSee('Editar empleado');
        $this->get(route('empleados.show', $inactivo))->assertForbidden();
        $this->get(route('empleados.edit', $activo))->assertForbidden();
        $this->get(route('empleados.papelera'))->assertForbidden();
        $this->post(route('empleados.restaurar', $borrado))->assertForbidden();

        $token = $recepcion->createToken('pruebas', ['*'])->plainTextToken;
        $this->getJson(self::API, $this->bearer($token))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonMissingPath('data.0.telefono');
        $this->getJson(self::API.'/'.$activo->id, $this->bearer($token))->assertOk()
            ->assertExactJson(['data' => ['id' => $activo->id, 'nombre' => $activo->nombre, 'cargo' => $activo->cargo]]);
        $this->getJson(self::API.'/'.$inactivo->id, $this->bearer($token))->assertForbidden();
        $this->getJson(self::API.'?fecha_desde=2024-01-01', $this->bearer($token))->assertUnprocessable();
        $this->postJson(self::API, $this->datos(), $this->bearer($token))->assertForbidden();
        $this->deleteJson(self::API.'/'.$activo->id, [], $this->bearer($token))->assertForbidden();
        $this->getJson(self::API.'/papelera', $this->bearer($token))->assertForbidden();
        $this->postJson(self::API.'/'.$borrado->id.'/restaurar', [], $this->bearer($token))->assertForbidden();
    }

    public function test_admin_api_crud_validates_fields_and_rejects_invalid_or_duplicate_accounts(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $cuenta = User::factory()->create(['role' => UserRole::Empleado]);
        $token = $admin->createToken('admin', ['empleados:leer', 'empleados:escribir', 'empleados:administrar'])->plainTextToken;
        $this->getJson(self::API)->assertUnauthorized();

        $this->postJson(self::API, [
            'nombre' => 'Ana 7', 'telefono' => 'ABC', 'correo_contacto' => 'inválido',
            'cargo' => '', 'fecha_ingreso' => now()->addDay()->toDateString(), 'estado' => 'baja', 'user_id' => $admin->id,
        ], $this->bearer($token))->assertUnprocessable()
            ->assertJsonValidationErrors(['nombre', 'telefono', 'correo_contacto', 'cargo', 'fecha_ingreso', 'estado', 'user_id']);

        $id = $this->postJson(self::API, $this->datos() + ['user_id' => $cuenta->id], $this->bearer($token))
            ->assertCreated()->assertJsonPath('data.user_id', $cuenta->id)->json('data.id');
        $ruta = self::API.'/'.$id;
        $this->getJson($ruta, $this->bearer($token))->assertOk()->assertJsonPath('data.telefono', $this->datos()['telefono']);
        $this->putJson($ruta, array_replace($this->datos(), ['cargo' => 'Manicurista', 'user_id' => $cuenta->id]), $this->bearer($token))
            ->assertOk()->assertJsonPath('data.cargo', 'Manicurista');
        $this->deleteJson($ruta, [], $this->bearer($token))->assertNoContent();
        $this->getJson($ruta, $this->bearer($token))->assertNotFound();
        $this->postJson(self::API, $this->datos() + ['user_id' => $cuenta->id], $this->bearer($token))
            ->assertUnprocessable()->assertJsonValidationErrors('user_id');
        $this->getJson(self::API.'/papelera?q=Manicurista', $this->bearer($token))->assertOk()->assertJsonPath('data.0.id', $id);
        $this->postJson($ruta.'/restaurar', [], $this->bearer($token))->assertOk()->assertJsonPath('data.deleted_at', null);
        $this->putJson($ruta, $this->datos() + ['user_id' => null], $this->bearer($token))
            ->assertOk()->assertJsonPath('data.user_id', null);
        $this->assertDatabaseHas('empleados', ['id' => $id, 'created_by' => $admin->id, 'updated_by' => $admin->id, 'deleted_by' => null]);
    }

    public function test_empleado_and_cliente_are_denied_and_access_requires_a_capability(): void
    {
        $this->get(route('empleados.index'))->assertRedirect(route('login'));
        $password = Str::random(24);

        foreach ([
            [UserRole::Administrador, ['empleados:leer', 'empleados:escribir', 'empleados:administrar']],
            [UserRole::RecepcionistaCajero, ['empleados:leer']],
            [UserRole::Empleado, []],
            [UserRole::Cliente, []],
        ] as [$rol, $esperadas]) {
            $usuario = User::factory()->create(['role' => $rol, 'password' => $password]);
            $this->postJson('/api/v1/login', ['email' => $usuario->email, 'password' => $password])->assertOk();
            $capacidades = array_values(array_filter($usuario->tokens()->sole()->abilities, fn ($valor) => str_starts_with($valor, 'empleados:')));
            $this->assertSame($esperadas, $capacidades);

            if ($esperadas === []) {
                $this->actingAs($usuario)->get(route('empleados.index'))->assertForbidden();
                $token = $usuario->createToken('amplio', ['*'])->plainTextToken;
                $this->getJson(self::API, $this->bearer($token))->assertForbidden();
            }
        }

        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $token = $admin->createToken('perfil', ['profile:read'])->plainTextToken;
        $this->getJson(self::API, $this->bearer($token))->assertForbidden();
    }

    public function test_web_and_api_share_filters_and_preserve_pagination_criteria(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin);
        Empleado::factory()->count(11)->create(array_replace($this->datos(), ['cargo' => 'Estilista', 'fecha_ingreso' => '2024-06-01']));
        Empleado::factory()->create(array_replace($this->datos(), ['cargo' => 'Estilista', 'estado' => 'inactivo']));
        Empleado::factory()->create(array_replace($this->datos(), ['cargo' => 'Manicurista', 'fecha_ingreso' => '2024-06-01']));
        $criterios = ['q' => 'estil', 'estado' => 'activo', 'fecha_desde' => '2024-06-01', 'fecha_hasta' => '2024-06-01', 'per_page' => 10];

        $this->get(route('empleados.index', $criterios))->assertOk()->assertSee('Mostrando 1–10 de 11')->assertSee('Siguiente');
        $this->get(route('empleados.index', ['fecha_desde' => '2025-01-01', 'fecha_hasta' => '2024-01-01']))
            ->assertRedirect(route('empleados.index'))->assertSessionHasErrors('fecha_hasta');
        $token = $admin->createToken('listar', ['empleados:leer'])->plainTextToken;
        $respuesta = $this->getJson(route('api.v1.empleados.index', $criterios), $this->bearer($token))
            ->assertOk()->assertJsonCount(10, 'data')->assertJsonPath('meta.total', 11);
        $this->assertStringContainsString('estado=activo', $respuesta->json('links.next'));
        $this->getJson($respuesta->json('links.next'), $this->bearer($token))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.current_page', 2);
        $this->getJson(self::API.'?q=sin-coincidencias&per_page=50', $this->bearer($token))
            ->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('meta.per_page', 50);
    }

    public function test_demo_seeder_creates_twelve_valid_audited_employees_without_replacing_records(): void
    {
        $admin = User::factory()->create(['email' => 'admin@glamora.test', 'role' => UserRole::Administrador]);
        $otroAdmin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($otroAdmin);
        $existente = Empleado::create($this->datos());

        $this->seed(EmpleadoDemoSeeder::class);
        $this->assertAuthenticatedAs($otroAdmin, 'web');
        $demo = Empleado::where('correo_contacto', 'glamora-empleado-demo-01@example.test')->sole();
        $demo->delete();
        $this->seed(EmpleadoDemoSeeder::class);

        $this->assertDatabaseCount('empleados', 13);
        $this->assertSoftDeleted($demo);
        $this->assertDatabaseHas('empleados', ['id' => $existente->id, 'nombre' => $existente->nombre, 'created_by' => $otroAdmin->id]);
        $fichas = Empleado::withTrashed()->where('created_by', $admin->id)->get();
        $this->assertCount(12, $fichas);
        foreach ($fichas as $ficha) {
            $datos = $ficha->only(['nombre', 'telefono', 'correo_contacto', 'cargo', 'estado']);
            $datos['fecha_ingreso'] = $ficha->fecha_ingreso->toDateString();
            $this->assertTrue(Validator::make($datos, (new GuardarEmpleadoRequest)->rules())->passes());
        }
    }

    private function datos(): array
    {
        return [
            'nombre' => 'Lucía Núñez',
            'telefono' => '+504 9234-5678',
            'correo_contacto' => 'privado@example.test',
            'cargo' => 'Estilista',
            'fecha_ingreso' => '2024-01-08',
            'estado' => 'activo',
        ];
    }

    private function bearer(string $token): array
    {
        Auth::forgetGuards();
        Auth::shouldUse('web');

        return ['Authorization' => 'Bearer '.$token];
    }
}
