<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AccesoTest extends TestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        foreach (glob(database_path('migrations/*.php')) as $archivo) {
            (require $archivo)->up();
        }
        $this->admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($this->admin);
    }

    public function test_panel_permisos_reales_y_revocacion(): void
    {
        $ruta = '/admin/usuarios';
        foreach (['', '/crear', '/roles', '/roles/crear', '/historial', '/'.$this->admin->id.'/editar'] as $url) {
            $this->get($ruta.$url)->assertOk();
        }
        $datos = ['nombre' => 'Asistente', 'activo' => 1, 'permisos' => ['clientes:leer', 'servicios:leer']];
        $this->post($ruta.'/roles', $datos)->assertSessionHasNoErrors()->assertRedirect();
        $rol = Rol::whereNombre('Asistente')->sole();
        $this->get($ruta.'/roles/'.$rol->id)->assertOk()->assertSee('clientes:leer');
        $clave = Str::random(5);
        $datosUsuario = ['name' => 'Alba', 'email' => 'alba@example.test', 'rol_id' => $rol->id, 'activo' => 1];
        $this->post($ruta, $datosUsuario + ['password' => $clave, 'password_confirmation' => $clave])
            ->assertSessionHasNoErrors()->assertRedirect();
        $cuenta = User::whereEmail($datosUsuario['email'])->sole();
        $this->assertTrue(Hash::check($clave, $cuenta->password));
        $this->delete($ruta.'/roles/'.$rol->id)->assertSessionHasErrors('rol');
        $this->actingAs($cuenta)->get('/admin/clientes')->assertOk();
        $this->get('/admin/clientes/create')->assertForbidden();
        $this->get('/admin/servicios')->assertOk();
        foreach ([$ruta, '/admin', '/admin/nominas', '/admin/ventas', '/admin/reservaciones', '/admin/empleados'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->post($ruta.'/roles', $datos)->assertForbidden();
        Auth::forgetGuards();
        $token = $this->postJson('/api/v1/login', ['email' => $cuenta->email, 'password' => $clave])
            ->assertOk()->assertJsonPath('user.role', 'Asistente')->json('access_token');
        $this->withToken($token)->getJson('/api/v1/me/permisos')->assertOk()->assertJsonFragment(['clientes:leer']);
        $this->getJson('/api/v1/clientes')->assertOk();
        $this->postJson('/api/v1/clientes', [])->assertForbidden();
        $this->getJson('/api/v1/nominas')->assertForbidden();
        $this->actingAs($this->admin, 'web');
        $datos['permisos'] = ['clientes:escribir'];
        $this->put($ruta.'/roles/'.$rol->id, $datos)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseCount('personal_access_tokens', 0);
        Auth::forgetGuards();
        $this->getJson('/api/v1/me')->assertUnauthorized();
        $this->actingAs($cuenta->fresh(), 'web')->get('/admin/clientes/create')->assertRedirect('/login');
        $this->post('/login', ['email' => $cuenta->email, 'password' => $clave])->assertRedirect();
        $this->get('/admin/clientes/create')->assertOk();
        $this->get('/admin/servicios')->assertForbidden();
        $this->actingAs($this->admin, 'web')->get($ruta.'/historial')->assertOk()->assertSee('Rol editado')->assertDontSee($clave);
        $this->assertStringNotContainsString($cuenta->password, DB::table('auditorias_acceso')->get()->toJson());
    }

    public function test_cambio_de_rol_clave_y_bloqueo_de_caja_sin_acceso_a_agenda(): void
    {
        $ruta = '/admin/usuarios';
        $datos = ['nombre' => 'Caja local', 'activo' => 1, 'permisos' => ['comercio:operar']];
        $this->post($ruta.'/roles', $datos)->assertSessionHasNoErrors();
        $rol = Rol::whereNombre($datos['nombre'])->sole();
        $cuenta = User::factory()->create(['role' => UserRole::Empleado]);
        $cuenta->createToken('anterior');
        $clave = Str::random(5);
        $this->put($ruta.'/'.$cuenta->id, $cuenta->only('name', 'email') + [
            'rol_id' => $rol->id, 'activo' => 1, 'password' => $clave, 'password_confirmation' => $clave,
        ])->assertSessionHasNoErrors();
        $cuenta->refresh();
        $this->assertTrue(Hash::check($clave, $cuenta->password));
        $this->assertSame($rol->id, $cuenta->rol_id);
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->actingAs($cuenta)->get('/admin/pos')->assertOk();
        $this->get('/admin/reservaciones')->assertForbidden();
        $this->get('/admin/usuarios/roles')->assertForbidden();
        $cuenta->createToken('caja');
        $this->actingAs($this->admin)->put($ruta.'/roles/'.$rol->id, ['activo' => 0] + $datos)
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->actingAs($cuenta->fresh())->get('/admin/pos')->assertRedirect('/login');
    }

    public function test_sistema_ultimo_administrador_y_desactivacion(): void
    {
        $ruta = '/admin/usuarios';
        $this->put($ruta.'/'.$this->admin->id, ['activo' => 0] + $this->admin->only('name', 'email', 'rol_id'))
            ->assertSessionHasErrors('rol_id');
        $this->assertTrue($this->admin->fresh()->activo);
        $this->put($ruta.'/roles/'.$this->admin->rol_id, [])->assertForbidden();
        $this->delete($ruta.'/roles/'.$this->admin->rol_id)->assertForbidden();
        $this->post($ruta.'/roles', ['nombre' => 'Intruso', 'activo' => 1, 'permisos' => ['nominas:administrar']])
            ->assertSessionHasErrors('permisos.0');
        $clave = Str::random(20);
        $cuenta = User::factory()->create(['role' => UserRole::Empleado, 'password' => $clave]);
        $cuenta->createToken('prueba', ['profile:read']);
        $this->put($ruta.'/'.$cuenta->id, ['activo' => 0] + $cuenta->only('name', 'email', 'rol_id'))->assertRedirect();
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->actingAs($cuenta->fresh())->get('/admin/reservaciones')->assertRedirect('/login');
        $datos = ['email' => $cuenta->email, 'password' => $clave];
        $this->post('/login', $datos)->assertSessionHasErrors('email');
        $this->postJson('/api/v1/login', $datos)->assertUnauthorized();
    }
}
