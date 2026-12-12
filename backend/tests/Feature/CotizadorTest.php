<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Empleado;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CotizadorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        foreach (glob(database_path('migrations/*.php')) as $archivo) {
            (require $archivo)->up();
        }
    }

    public function test_quote_sums_exact_prices_and_recalculates_current_prices(): void
    {
        [$uno, $dos, $inactivo] = $this->servicios();
        Auth::forgetGuards();
        $ruta = '/cotizador?'.http_build_query(['servicios' => [$uno->id, $dos->id]]);
        $this->get($ruta)->assertOk()->assertSee('L 150.55')->assertSee('85 min')->assertSee('Restablecer')->assertDontSee($inactivo->nombre);
        $this->assertGuest();
        $this->getJson('/cotizador?'.http_build_query(['servicios' => [$inactivo->id]]))->assertUnprocessable();
        $this->getJson('/cotizador?'.http_build_query(['servicios' => [$uno->id, $uno->id]]))->assertUnprocessable();
        $this->getJson('/api/v1/cotizador')->assertUnauthorized();
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin);
        $uno->update(['precio' => '111.20']);
        $token = $admin->createToken('cotizador', ['profile:read'])->plainTextToken;
        Auth::forgetGuards();
        $this->withToken($token)->getJson('/api/v1'.$ruta)->assertOk()
            ->assertJsonPath('data.total', '161.65')->assertJsonPath('data.duracion_minutos', 85);
        $this->assertDatabaseCount('reservaciones', 0);
        $this->assertDatabaseCount('ventas', 0);
    }

    public function test_booking_requires_login_and_prefills_only_assignable_active_services(): void
    {
        [$uno, $dos, $inactivo] = $this->servicios();
        $profesional = Empleado::factory()->create();
        $profesional->servicios()->attach($uno);
        Auth::forgetGuards();
        $ruta = '/reservar?'.http_build_query(['servicios' => [$uno->id, $dos->id]]);
        $this->get($ruta)->assertRedirect(route('login'));
        $cliente = User::factory()->create(['role' => UserRole::Cliente]);
        $this->actingAs($cliente)->get($ruta)->assertOk()
            ->assertSee('Profesional para '.$uno->nombre)
            ->assertSee('no tienen un profesional habilitado')
            ->assertSee($dos->nombre);
        $this->getJson('/reservar?'.http_build_query(['servicios' => [$inactivo->id]]))->assertUnprocessable();
        $this->assertDatabaseCount('reservaciones', 0);
    }

    private function servicios(): array
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin);

        return [
            Servicio::factory()->create(['nombre' => 'Corte editorial', 'precio' => '100.10', 'duracion_minutos' => 45]),
            Servicio::factory()->create(['nombre' => 'Mascarilla breve', 'precio' => '50.45', 'duracion_minutos' => 40]),
            Servicio::factory()->create(['nombre' => 'Servicio inactivo de prueba', 'estado' => 'inactivo']),
        ];
    }
}
