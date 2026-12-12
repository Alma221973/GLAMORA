<?php

namespace Tests\Feature\Servicios;

use App\Enums\UserRole;
use App\Http\Requests\GuardarServicioRequest;
use App\Models\Servicio;
use App\Models\User;
use Database\Seeders\ServicioDemoSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Tests\TestCase;

class ServicioModuloTest extends TestCase
{
    private const API = '/api/v1/servicios';

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());

        foreach ([
            '0001_01_01_000000_create_users_table.php',
            '2026_12_11_051346_create_personal_access_tokens_table.php',
            '2026_12_11_232358_create_clientes_table.php',
            '2026_12_12_011220_create_servicios_table.php',
            '2026_12_12_020537_create_reservacions_table.php',
            '2026_12_12_155659_create_valoracion_servicios_table.php',
        ] as $archivo) {
            (require database_path('migrations/'.$archivo))->up();
        }
    }

    public function test_web_crud_and_restoration_control_publication_and_preserve_the_audit(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $editor = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin)->get(route('servicios.create'))->assertOk()->assertSee('Nuevo servicio');
        $this->post(route('servicios.store'), $this->datos() + ['created_by' => 999])->assertSessionHasNoErrors();
        $servicio = Servicio::sole();

        $this->get(route('servicios.show', $servicio))->assertOk()->assertSee('Confirmar eliminación');
        $this->get(route('servicios.edit', $servicio))->assertOk();
        $this->get('/servicios')->assertOk()->assertSee($servicio->nombre)->assertSee('350.00')->assertSee('45 min');
        $this->actingAs($editor)->put(route('servicios.update', $servicio), $this->datos())
            ->assertRedirect(route('servicios.show', $servicio));
        $this->delete(route('servicios.destroy', $servicio))->assertRedirect(route('servicios.index'));
        $this->assertSoftDeleted('servicios', ['id' => $servicio->id, 'created_by' => $admin->id, 'deleted_by' => $editor->id]);
        $this->get('/servicios')->assertOk()->assertDontSee($servicio->nombre);
        $this->get(route('servicios.papelera'))->assertOk()->assertSee('Restaurar');

        $this->actingAs($admin)->post(route('servicios.restaurar', $servicio))->assertRedirect(route('servicios.show', $servicio));
        $this->assertDatabaseHas('servicios', ['id' => $servicio->id, 'deleted_by' => null, 'deleted_at' => null, 'updated_by' => $admin->id]);
        Auth::forgetGuards();
        $this->get('/servicios')->assertOk()->assertSee($servicio->nombre);
        $this->get('/admin/servicios')->assertRedirect(route('login'));
    }

    public function test_api_crud_validates_business_rules_including_unique_pairs_in_trash(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $token = $admin->createToken('admin', ['servicios:leer', 'servicios:escribir', 'servicios:administrar'])->plainTextToken;
        $this->postJson(self::API, [
            'nombre' => '', 'categoria' => [], 'descripcion' => '', 'precio' => '30.011',
            'duracion_minutos' => 721, 'estado' => 'baja', 'imagen_ruta' => 'privado/x.png',
        ], $this->bearer($token))->assertUnprocessable()
            ->assertJsonValidationErrors(['nombre', 'categoria', 'descripcion', 'precio', 'duracion_minutos', 'estado', 'imagen_ruta']);

        $this->postJson(self::API, array_replace($this->datos(), ['precio' => 0, 'duracion_minutos' => 0]), $this->bearer($token))
            ->assertUnprocessable()->assertJsonValidationErrors(['precio', 'duracion_minutos']);
        $id = $this->postJson(self::API, $this->datos(), $this->bearer($token))->assertCreated()->json('data.id');
        $ruta = self::API.'/'.$id;
        $this->getJson($ruta, $this->bearer($token))->assertOk()->assertJsonPath('data.precio', '350.00');
        $this->putJson($ruta, array_replace($this->datos(), ['precio' => '500.01', 'duracion_minutos' => 720]), $this->bearer($token))
            ->assertOk()->assertJsonPath('data.duracion_minutos', 720);
        $this->deleteJson($ruta, [], $this->bearer($token))->assertNoContent();
        $this->getJson($ruta, $this->bearer($token))->assertNotFound();
        $this->postJson(self::API, $this->datos(), $this->bearer($token))->assertUnprocessable()->assertJsonValidationErrors('nombre');
        $this->postJson(self::API, array_replace($this->datos(), ['categoria' => 'Otra categoría']), $this->bearer($token))->assertCreated();
        $this->getJson(self::API.'/papelera?q=personalizado', $this->bearer($token))->assertOk()->assertJsonPath('data.0.id', $id);
        $this->postJson($ruta.'/restaurar', [], $this->bearer($token))->assertOk()->assertJsonPath('data.deleted_at', null);
        $this->postJson($ruta.'/restaurar', [], $this->bearer($token))->assertNotFound();
        $this->assertDatabaseHas('servicios', ['id' => $id, 'created_by' => $admin->id, 'updated_by' => $admin->id, 'deleted_by' => null]);
    }

    public function test_catalog_and_internal_queries_filter_and_paginate_with_scope(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin);
        Servicio::factory()->count(11)->create(['categoria' => 'Cabello', 'precio' => '350.00']);
        Servicio::factory()->create(['categoria' => 'Cabello', 'estado' => 'inactivo', 'nombre' => 'Ficha privada']);
        Servicio::factory()->create(['categoria' => 'Facial', 'nombre' => 'Ficha facial']);
        Servicio::factory()->create(['categoria' => 'Cabello', 'precio' => '700.00', 'nombre' => 'Ficha de mayor precio']);
        $criterios = ['q' => 'CABELLO', 'categoria' => 'Cabello', 'precio_desde' => '300', 'precio_hasta' => '400', 'per_page' => 10];

        $publico = $this->get(route('servicios.catalogo', $criterios))->assertOk()->assertSee('Mostrando 1–10 de 11')
            ->assertDontSee('Ficha privada')->assertDontSee('Ficha facial')->assertDontSee('Ficha de mayor precio');
        $this->get($publico->viewData('servicios')->nextPageUrl())->assertOk()->assertSee('Mostrando 11–11 de 11');
        $this->get(route('servicios.index', ['estado' => 'inactivo']))->assertOk()->assertSee('Ficha privada');
        $token = $admin->createToken('listar', ['servicios:leer'])->plainTextToken;
        $respuesta = $this->getJson(route('api.v1.servicios.index', $criterios + ['estado' => 'activo']), $this->bearer($token))
            ->assertOk()->assertJsonCount(10, 'data')->assertJsonPath('meta.total', 11);
        $this->assertStringContainsString('categoria=Cabello', $respuesta->json('links.next'));
        $this->getJson($respuesta->json('links.next'), $this->bearer($token))->assertOk()->assertJsonCount(1, 'data');
        $this->getJson(self::API.'?precio_desde=500&precio_hasta=300&per_page=100', $this->bearer($token))
            ->assertUnprocessable()->assertJsonValidationErrors(['precio_hasta', 'per_page']);
    }

    public function test_roles_and_token_abilities_limit_internal_access(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin);
        $activo = Servicio::create($this->datos());
        $inactivo = Servicio::create(array_replace($this->datos(), ['nombre' => 'Solo administración', 'estado' => 'inactivo']));
        Auth::forgetGuards();

        $this->getJson(self::API)->assertUnauthorized();
        $password = Str::random(22);

        foreach ([
            [UserRole::Administrador, ['servicios:leer', 'servicios:escribir', 'servicios:administrar']],
            [UserRole::RecepcionistaCajero, ['servicios:leer']],
            [UserRole::Empleado, ['servicios:leer']],
            [UserRole::Cliente, []],
        ] as [$rol, $esperadas]) {
            $usuario = User::factory()->create(['role' => $rol, 'password' => $password]);
            $token = $this->postJson('/api/v1/login', ['email' => $usuario->email, 'password' => $password])->assertOk()->json('access_token');
            $capacidades = array_values(array_filter($usuario->tokens()->sole()->abilities, fn ($v) => str_starts_with($v, 'servicios:')));
            $this->assertSame($esperadas, $capacidades);
            $this->getJson(self::API, $this->bearer($token))->assertStatus($esperadas ? 200 : 403);

            if ($rol !== UserRole::Administrador) {
                $amplio = $usuario->createToken('amplio', ['*'])->plainTextToken;
                $this->postJson(self::API, $this->datos(), $this->bearer($amplio))->assertForbidden();
                $this->getJson(self::API.'/papelera', $this->bearer($amplio))->assertForbidden();
            }
            if ($rol === UserRole::RecepcionistaCajero || $rol === UserRole::Empleado) {
                $this->getJson(self::API.'/'.$activo->id, $this->bearer($token))->assertOk()->assertJsonMissingPath('data.descripcion');
                $this->getJson(self::API.'/'.$inactivo->id, $this->bearer($token))->assertForbidden();
                Auth::forgetGuards();
                $this->actingAs($usuario, 'web')->get(route('servicios.index'))->assertOk()->assertDontSee($inactivo->nombre);
                $this->get(route('servicios.edit', $activo))->assertForbidden();
            }
        }

        $sinCapacidad = $admin->createToken('perfil', ['profile:read'])->plainTextToken;
        $this->getJson(self::API, $this->bearer($sinCapacidad))->assertForbidden();
    }

    public function test_storage_accepts_real_images_and_never_deletes_existing_files(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin);
        $this->from(route('servicios.create'))->post(route('servicios.store'), $this->datos() + [
            'imagen' => UploadedFile::fake()->createWithContent('aparente.png', '<svg/>'),
        ])->assertSessionHasErrors('imagen');
        $this->assertDatabaseCount('servicios', 0);

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jIPcAAAAASUVORK5CYII=');
        $this->post(route('servicios.store'), $this->datos() + [
            'imagen' => UploadedFile::fake()->createWithContent('foto.png', $png),
        ])->assertSessionHasNoErrors();

        $servicio = Servicio::sole();
        $primeraRuta = $servicio->imagen_ruta;
        Storage::disk('local')->assertExists($primeraRuta);
        $url = route('servicios.imagen', $servicio);
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
        $servicio->estado = 'inactivo';
        $servicio->save();
        Auth::forgetGuards();
        $this->get($url)->assertNotFound();

        $this->actingAs($admin)->put(route('servicios.update', $servicio), $this->datos() + [
            'imagen' => UploadedFile::fake()->createWithContent('otra.png', $png),
        ])->assertSessionHasNoErrors();
        $nuevaRuta = $servicio->fresh()->imagen_ruta;
        $this->assertNotSame($primeraRuta, $nuevaRuta);
        $token = $admin->createToken('imagen', ['servicios:escribir'])->plainTextToken;
        $this->post(self::API.'/'.$servicio->id, $this->datos() + [
            '_method' => 'PUT',
            'imagen' => UploadedFile::fake()->createWithContent('api.png', $png),
        ], $this->bearer($token) + ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('data.imagen_url', $url);
        $rutaApi = $servicio->fresh()->imagen_ruta;
        $this->assertNotSame($nuevaRuta, $rutaApi);
        $this->actingAs($admin, 'web');
        $this->delete(route('servicios.destroy', $servicio))->assertRedirect(route('servicios.index'));
        Storage::disk('local')->assertExists([$primeraRuta, $nuevaRuta, $rutaApi]);
        Auth::forgetGuards();
        $this->get($url)->assertNotFound();
    }

    public function test_demo_seeder_is_idempotent_audited_and_generates_valid_services(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['email' => 'admin@glamora.test', 'role' => UserRole::Administrador]);
        $otro = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($otro);
        $existente = Servicio::create($this->datos());

        $this->seed(ServicioDemoSeeder::class);
        $this->assertAuthenticatedAs($otro, 'web');
        $fichas = Servicio::where('created_by', $admin->id)->get();
        $this->assertCount(15, $fichas);
        $rutas = $fichas->pluck('imagen_ruta');
        $this->assertCount(15, $rutas->unique());
        $catalogo = $this->get('/servicios?per_page=20')->assertOk();
        foreach ($fichas as $ficha) {
            $url = route('servicios.imagen', $ficha);
            $catalogo->assertSee($url);
            $this->get(route('servicios.show', $ficha))->assertOk()->assertSee($url);
            $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
            $imagen = getimagesizefromstring(Storage::disk('local')->get($ficha->imagen_ruta));
            $this->assertSame(IMAGETYPE_JPEG, $imagen[2]);
            $this->assertLessThanOrEqual(900, max($imagen[0], $imagen[1]));
        }

        $demo = $fichas->firstWhere('nombre', 'Corte femenino');
        $demo->delete();
        $editado = $fichas->firstWhere('nombre', 'Balayage Premium');
        $editado->update(['precio' => '1999.00']);
        $rutaPersonalizada = 'servicios/00000000-0000-4000-8000-000000000001.jpg';
        $contenidoPersonalizado = Storage::disk('local')->get($demo->imagen_ruta);
        Storage::disk('local')->put($rutaPersonalizada, $contenidoPersonalizado);
        $editado->imagen_ruta = $rutaPersonalizada;
        $editado->save();
        $this->seed(ServicioDemoSeeder::class);
        $this->assertDatabaseCount('servicios', 16);
        $this->assertSoftDeleted($demo);
        $this->assertSame($demo->imagen_ruta, Servicio::withTrashed()->findOrFail($demo->id)->imagen_ruta);
        $this->assertSame('1999.00', $editado->fresh()->precio);
        $this->assertSame($rutaPersonalizada, $editado->fresh()->imagen_ruta);
        $this->assertSame($contenidoPersonalizado, Storage::disk('local')->get($rutaPersonalizada));
        Storage::disk('local')->assertExists($rutas->all());
        $this->assertCount(16, Storage::disk('local')->allFiles('servicios'));
        $this->assertDatabaseHas('servicios', ['id' => $existente->id, 'created_by' => $otro->id, 'precio' => '350.00']);

        $servicios = Servicio::withTrashed()->where('created_by', $admin->id)->get();
        $this->assertCount(15, $servicios);
        foreach ($servicios as $servicio) {
            $request = new GuardarServicioRequest;
            $datos = $servicio->only($servicio->getFillable());
            $request->merge($datos);
            $reglas = $request->rules();
            array_pop($reglas['nombre']); // La unicidad en fila existente se prueba por la API.
            $this->assertTrue(Validator::make($datos, $reglas)->passes());
        }
    }

    private function datos(): array
    {
        return ['nombre' => 'Cuidado personalizado', 'categoria' => 'Cabello', 'descripcion' => 'Servicio con acabado personalizado.',
            'precio' => '350.00', 'duracion_minutos' => 45, 'estado' => 'activo'];
    }

    private function bearer(string $token): array
    {
        Auth::forgetGuards();
        Auth::shouldUse('web');

        return ['Authorization' => 'Bearer '.$token];
    }
}
