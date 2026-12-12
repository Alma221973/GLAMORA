<?php

namespace Tests\Feature\Clientes;

use App\Enums\UserRole;
use App\Models\Cliente;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ClienteWebTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $connection = DB::connection();
        $this->assertSame('sqlite', $connection->getDriverName());
        $this->assertSame(':memory:', $connection->getDatabaseName());

        foreach ([
            '0001_01_01_000000_create_users_table.php',
            '2026_12_11_232358_create_clientes_table.php',
            '2026_12_12_002052_make_telefono_required_on_clientes_table.php',
        ] as $file) {
            (require database_path('migrations/'.$file))->up();
        }
    }

    public function test_administrator_can_manage_clients_and_delete_them_softly(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin);

        $this->get(route('clientes.index'))->assertOk()->assertSee('Aún no hay clientes registrados.');
        $this->get(route('clientes.create'))->assertOk()->assertSee('name="_token"', false);
        $this->post(route('clientes.store'), [
            'nombre' => 'Ana Flores',
            'telefono' => '0022345678',
            'correo_contacto' => 'ana@example.test',
            'fecha_nacimiento' => '1995-05-20',
            'created_by' => 999,
            'user_id' => $admin->id,
        ])->assertSessionHasNoErrors();

        $cliente = Cliente::query()->sole();
        $this->assertSame($admin->id, $cliente->created_by);
        $this->assertNull($cliente->user_id);
        $this->get(route('clientes.index'))->assertOk()->assertSee('Ana Flores');
        $this->get(route('clientes.show', $cliente))->assertOk()->assertSee('0022345678')->assertSee('Confirmar eliminación');
        $this->get(route('clientes.edit', $cliente))->assertOk()->assertSee('Ana Flores');

        $this->put(route('clientes.update', $cliente), ['nombre' => 'Ana López', 'telefono' => '0022345678', 'updated_by' => 999])
            ->assertRedirect(route('clientes.show', $cliente));
        $this->assertDatabaseHas('clientes', ['id' => $cliente->id, 'nombre' => 'Ana López', 'updated_by' => $admin->id]);

        $this->delete(route('clientes.destroy', $cliente))->assertRedirect(route('clientes.index'));
        $this->assertSoftDeleted('clientes', ['id' => $cliente->id, 'deleted_by' => $admin->id]);
        $this->get(route('clientes.index'))->assertOk()->assertDontSee('Ana López');
        $this->get(route('clientes.show', $cliente))->assertNotFound();
    }

    public function test_reception_can_create_and_edit_but_cannot_delete_or_enter_admin_dashboard(): void
    {
        $recepcion = User::factory()->create(['role' => UserRole::RecepcionistaCajero]);
        $this->actingAs($recepcion);

        $this->get(route('home'))->assertOk()
            ->assertSee('href="'.route('clientes.index').'"', false)
            ->assertDontSee('href="'.route('admin.dashboard').'"', false);
        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->get(route('clientes.index'))->assertOk();
        $this->get(route('clientes.create'))->assertOk();
        $this->post(route('clientes.store'), ['nombre' => 'Lucía', 'telefono' => '9988-5678'])->assertSessionHasNoErrors();
        $cliente = Cliente::query()->sole();
        $this->get(route('clientes.edit', $cliente))->assertOk();
        $this->put(route('clientes.update', $cliente), ['nombre' => 'Lucía Mejía', 'telefono' => '9988-5678'])
            ->assertRedirect(route('clientes.show', $cliente));

        $this->get(route('clientes.show', $cliente))->assertOk()->assertDontSee('Confirmar eliminación');
        $this->delete(route('clientes.destroy', $cliente))->assertForbidden();
        $this->assertDatabaseHas('clientes', ['id' => $cliente->id, 'nombre' => 'Lucía Mejía', 'deleted_at' => null]);
    }

    public function test_invalid_data_is_rejected_on_create_and_update(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Administrador]));
        $datos = ['correo_contacto' => 'invalido', 'fecha_nacimiento' => now()->addDay()->toDateString()];

        $this->from(route('clientes.create'))->post(route('clientes.store'), $datos)
            ->assertRedirect(route('clientes.create'))
            ->assertSessionHasErrors(['nombre', 'telefono', 'correo_contacto', 'fecha_nacimiento']);
        $this->assertDatabaseCount('clientes', 0);

        $cliente = Cliente::create(['nombre' => 'Original', 'telefono' => '2234-5678']);
        $this->from(route('clientes.edit', $cliente))->put(route('clientes.update', $cliente), $datos)
            ->assertRedirect(route('clientes.edit', $cliente))
            ->assertSessionHasErrors(['nombre', 'telefono', 'correo_contacto', 'fecha_nacimiento']);
        $this->assertSame('Original', $cliente->fresh()->nombre);
    }

    public function test_form_shows_specific_errors_and_retains_valid_input(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Administrador]));

        $respuesta = $this->from(route('clientes.create'))->post(route('clientes.store'), [
            'nombre' => 'María del Carmen',
            'telefono' => 'solo letras',
            'correo_contacto' => 'maria+salon@example.test',
            'fecha_nacimiento' => '2024-02-30',
        ])->assertRedirect(route('clientes.create'))
            ->assertSessionHasErrors(['telefono', 'fecha_nacimiento'])
            ->assertSessionHasInput('nombre', 'María del Carmen');

        $cookie = config('session.cookie');
        $this->withCookie($cookie, $respuesta->getCookie($cookie)->getValue())
            ->get(route('clientes.create'))->assertOk()
            ->assertSee('Escribe un teléfono de 7 a 15 dígitos.')
            ->assertSee('Selecciona una fecha de nacimiento válida.')
            ->assertSee('value="maria+salon@example.test"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('autofocus', false)
            ->assertSee('max="'.today()->toDateString().'"', false);
        $this->assertDatabaseCount('clientes', 0);
    }

    public function test_contact_formats_and_optional_fields_accept_reasonable_values(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::RecepcionistaCajero]));
        $telefono = '+504 (2234) 5678';

        $this->post(route('clientes.store'), [
            'nombre' => "  María   Núñez D'Ávila  ",
            'telefono' => $telefono,
            'correo_contacto' => 'ana+salon@example.test',
            'fecha_nacimiento' => '2000-02-29',
        ])->assertSessionHasNoErrors();
        $cliente = Cliente::query()->sole();
        $this->assertSame($telefono, $cliente->telefono);
        $this->assertSame("María Núñez D'Ávila", $cliente->nombre);
        $this->post(route('clientes.store'), [
            'nombre' => 'J. Peña-López',
            'telefono' => '+1 (202) 555-0123',
            'correo_contacto' => 'ana+salon@example.test',
        ])->assertSessionHasNoErrors();
        $this->get(route('clientes.index'))->assertOk()
            ->assertSee(route('clientes.show', $cliente))->assertSee(route('clientes.edit', $cliente));

        $this->put(route('clientes.update', $cliente), [
            'nombre' => "D'Ávila",
            'telefono' => '2234-5678',
            'correo_contacto' => '',
            'fecha_nacimiento' => '',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('clientes', ['id' => $cliente->id, 'telefono' => '2234-5678', 'correo_contacto' => null, 'fecha_nacimiento' => null]);
    }

    public function test_name_and_phone_are_checked_on_create_and_update(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Administrador]));
        $cliente = Cliente::create(['nombre' => 'Original', 'telefono' => '2234-5678']);

        foreach ([
            ['nombre' => 'Ana 7', 'telefono' => ''],
            ['nombre' => '    ', 'telefono' => '2234abc9'],
            ['nombre' => 'Ana@', 'telefono' => '123'],
        ] as $datos) {
            $this->post(route('clientes.store'), $datos)->assertSessionHasErrors(['nombre', 'telefono']);
            $this->put(route('clientes.update', $cliente), $datos)->assertSessionHasErrors(['nombre', 'telefono']);
        }

        $this->assertDatabaseCount('clientes', 1);
        $this->assertSame('Original', $cliente->fresh()->nombre);
    }

    public function test_guest_employee_and_client_cannot_access_the_module(): void
    {
        $this->get(route('clientes.index'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create(['role' => UserRole::Administrador]));
        $cliente = Cliente::create(['nombre' => 'Original', 'telefono' => '2234-5678']);

        foreach ([UserRole::Empleado, UserRole::Cliente] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->get(route('clientes.index'))->assertForbidden();
            $this->get(route('clientes.create'))->assertForbidden();
            $this->get(route('clientes.show', $cliente))->assertForbidden();
            $this->get(route('clientes.edit', $cliente))->assertForbidden();
            $this->post(route('clientes.store'), ['nombre' => 'Otro'])->assertForbidden();
            $this->put(route('clientes.update', $cliente), ['nombre' => 'Otro'])->assertForbidden();
            $this->delete(route('clientes.destroy', $cliente))->assertForbidden();
        }

        $this->assertDatabaseHas('clientes', ['id' => $cliente->id, 'nombre' => 'Original', 'deleted_at' => null]);
        $this->assertDatabaseCount('clientes', 1);
    }

    public function test_search_matches_partial_name_phone_and_email_without_showing_deleted_clients(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::RecepcionistaCajero]));
        $this->registrarCliente('Ana Flores', '2026-05-12 12:00:00', '2234-5678', 'contacto@example.test');
        $this->registrarCliente('Otro perfil', '2026-05-12 12:00:00');
        $this->registrarCliente('Ana Borrada', '2026-05-12 12:00:00')->delete();

        foreach (['FLORES', '34-56', 'TACTO@EXAMPLE'] as $busqueda) {
            $this->get(route('clientes.index', ['q' => $busqueda]))
                ->assertOk()->assertSee('1 cliente encontrado')->assertSee('Ana Flores')
                ->assertDontSee('Otro perfil')->assertDontSee('Ana Borrada');
        }

        $this->get(route('clientes.index', ['q' => '%_']))
            ->assertOk()->assertSee('No encontramos coincidencias.')->assertSee('0 clientes encontrados')
            ->assertSee('href="'.route('clientes.index').'"', false);
    }

    public function test_date_filters_work_independently_and_combine_with_search(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Administrador]));
        $this->registrarCliente('Ana Temprana', '2026-05-01 23:59:59');
        $this->registrarCliente('Ana En Rango', '2026-05-02 23:59:59');
        $this->registrarCliente('Berta En Rango', '2026-05-02 00:00:00');
        $this->registrarCliente('Ana Posterior', '2026-05-03 00:00:00');

        $this->get(route('clientes.index', ['fecha_desde' => '2026-05-02']))
            ->assertOk()->assertSee('Ana Posterior')->assertSee('Berta En Rango')->assertDontSee('Ana Temprana');
        $this->get(route('clientes.index', ['fecha_hasta' => '2026-05-02']))
            ->assertOk()->assertSee('Ana Temprana')->assertSee('Ana En Rango')->assertDontSee('Ana Posterior');
        $this->get(route('clientes.index', ['q' => 'Ana', 'fecha_desde' => '2026-05-02', 'fecha_hasta' => '2026-05-02']))
            ->assertOk()->assertSee('Ana En Rango')->assertDontSee('Berta En Rango')
            ->assertDontSee('Ana Temprana')->assertDontSee('Ana Posterior');
    }

    public function test_pagination_uses_requested_size_and_keeps_validated_criteria(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Administrador]));

        for ($i = 1; $i <= 51; $i++) {
            $this->registrarCliente(sprintf('Ficha Serie %02d', $i), '2026-05-02 12:00:00');
        }

        $this->get(route('clientes.index'))->assertOk()
            ->assertSee('Mostrando 1–10 de 51')->assertDontSee('Ficha Serie 11');
        $this->get(route('clientes.index', ['per_page' => 50]))->assertOk()
            ->assertSee('Mostrando 1–50 de 51')->assertDontSee('Ficha Serie 51');

        $criterios = ['q' => 'Serie', 'fecha_desde' => '2026-05-01', 'fecha_hasta' => '2026-05-02', 'per_page' => 20];
        $primera = $this->get(route('clientes.index', $criterios))->assertOk()
            ->assertSee('Mostrando 1–20 de 51');
        $siguiente = $primera->viewData('clientes')->nextPageUrl();
        $primera->assertSee($siguiente)->assertSee('Siguiente');
        parse_str(parse_url($siguiente, PHP_URL_QUERY), $parametros);
        $this->assertSame($criterios + ['page' => '2'], array_replace($parametros, ['per_page' => (int) $parametros['per_page']]));

        $this->get($siguiente)->assertOk()->assertSee('Mostrando 21–40 de 51')
            ->assertSee('Ficha Serie 21')->assertDontSee('Ficha Serie 20')->assertSee('aria-current="page"', false);
        $this->get(route('clientes.index', $criterios + ['page' => 99]))->assertOk()->assertSee('Ir a la primera página');
    }

    public function test_invalid_filters_and_page_sizes_are_rejected(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Administrador]));

        $this->get(route('clientes.index', ['fecha_desde' => '2026-05-03', 'fecha_hasta' => '2026-05-02', 'per_page' => 100, 'page' => 0]))
            ->assertRedirect(route('clientes.index'))->assertSessionHasErrors(['fecha_hasta', 'per_page', 'page']);
        $this->get(route('clientes.index', ['fecha_desde' => '2026-02-30', 'q' => str_repeat('a', 101)]))
            ->assertRedirect(route('clientes.index'))->assertSessionHasErrors(['fecha_desde', 'q']);
    }

    private function registrarCliente(string $nombre, string $fecha, string $telefono = '9988-1234', ?string $correo = null): Cliente
    {
        $cliente = new Cliente(['nombre' => $nombre, 'telefono' => $telefono, 'correo_contacto' => $correo]);
        $cliente->created_at = $fecha;
        $cliente->save();

        return $cliente;
    }
}
