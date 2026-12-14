<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class RegistroTest extends TestCase
{
    private array $datos;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        foreach (glob(database_path('migrations/*.php')) as $archivo) {
            (require $archivo)->up();
        }
        $clave = Str::random(24);
        $this->datos = [
            'nombre' => 'Ana López', 'telefono' => '99887766', 'email' => 'ana@example.test',
            'password' => $clave, 'password_confirmation' => $clave,
        ];
    }

    public function test_longitud_de_claves_nuevas_y_compatibilidad_con_cuentas_anteriores(): void
    {
        $this->get('/registro')->assertSee('minlength="5"', false);
        foreach (['', '     ', 'abcd', str_repeat('é', 37), "abc\0def"] as $clave) {
            $this->post('/registro', ['password' => $clave, 'password_confirmation' => $clave] + $this->datos)
                ->assertSessionHasErrors('password');
        }
        $this->assertDatabaseCount('users', 0);
    }

    public function test_login_anterior_y_claves_sin_requisitos_de_composicion(): void
    {
        $anterior = User::factory()->create(['password' => 'abc', 'role' => UserRole::Cliente]);
        $this->post('/login', ['email' => $anterior->email, 'password' => 'abc'])->assertRedirect('/mi-cuenta');
        $this->assertAuthenticatedAs($anterior);
        $this->post('/logout');
        foreach (['abcde', '12345', str_repeat('é', 36)] as $i => $clave) {
            $this->post('/registro', ['email' => "prueba$i@example.test", 'password' => $clave,
                'password_confirmation' => $clave] + $this->datos)->assertRedirect('/mi-cuenta');
            $this->assertTrue(Hash::check($clave, Auth::user()->password));
            $this->post('/logout');
        }
    }

    public function test_registro_valida_y_guarda_el_cumpleanos_en_la_ficha(): void
    {
        $this->get('/registro')->assertSee('Fecha de nacimiento (opcional)');
        foreach (['2001-02-29', today()->addDay()->toDateString()] as $fecha) {
            $this->post('/registro', $this->datos + ['fecha_nacimiento' => $fecha])
                ->assertSessionHasErrors('fecha_nacimiento');
        }
        $this->post('/registro', $this->datos + ['fecha_nacimiento' => '2000-02-29'])
            ->assertRedirect('/mi-cuenta');
        $this->assertSame('2000-02-29', Cliente::sole()->fecha_nacimiento->toDateString());
    }

    public function test_alta_compra_y_reingreso_desde_cotizador(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Administrador]));
        $producto = Producto::factory()->create(['existencia' => 3, 'estado' => 'activo']);
        Auth::forgetGuards();
        $this->get('/registro')->assertOk()->assertSee('Crear mi cuenta');
        $this->post('/registro', $this->datos + [
            'role' => 'administrador', 'rol_id' => DB::table('roles')->where('nombre', 'administrador')->value('id'),
            'user_id' => 1, 'activo' => false,
        ])->assertRedirect('/mi-cuenta');
        $cuenta = User::whereEmail($this->datos['email'])->sole();
        $this->assertAuthenticatedAs($cuenta);
        $this->get('/mi-cuenta')->assertOk()->assertSee('Mi cuenta')->assertDontSee('>Inicio<', false);
        $this->assertSame(UserRole::Cliente, $cuenta->role);
        $this->assertSame('cliente', DB::table('roles')->where('id', $cuenta->rol_id)->value('nombre'));
        $this->assertTrue((bool) $cuenta->activo);
        $this->assertTrue(Hash::check($this->datos['password'], $cuenta->password));
        $this->assertDatabaseHas('clientes', ['user_id' => $cuenta->id, 'created_by' => $cuenta->id]);
        $this->get('/admin')->assertForbidden();
        $this->post('/mis-pedidos')->assertSessionHasErrors(['items', 'clave_solicitud']);
        $this->post('/carrito', ['producto_id' => $producto->id, 'cantidad' => 1])->assertRedirect();
        $this->post('/mis-pedidos', ['clave_solicitud' => (string) Str::uuid()])->assertRedirect();
        $this->assertSame(Cliente::sole()->id, Pedido::sole()->cliente_id);
        $this->assertDatabaseCount('pagos', 0);
        $this->post('/logout')->assertRedirect();
        $this->assertGuest();
        $destino = '/reservar?servicios%5B0%5D=1';
        $this->get($destino)->assertRedirect('/login');
        $this->post('/login', $this->datos)->assertRedirect($destino);
    }

    public function test_no_se_apropia_de_fichas_anteriores_ni_acepta_datos_invalidos(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Administrador]));
        $cliente = Cliente::factory()->create(['correo_contacto' => $this->datos['email']]);
        Auth::forgetGuards();
        $this->post('/registro', $this->datos)->assertSessionHasErrors('email');
        $this->assertNull($cliente->fresh()->user_id);
        $this->post('/registro', ['telefono' => 'xx', 'password_confirmation' => ''] + $this->datos)
            ->assertSessionHasErrors(['telefono', 'password']);
        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
    }
}
