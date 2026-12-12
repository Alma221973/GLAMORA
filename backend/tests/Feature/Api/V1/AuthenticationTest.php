<?php

namespace Tests\Feature\Api\V1;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $connection = DB::connection();
        $this->assertSame('sqlite', $connection->getDriverName());
        $this->assertSame(':memory:', $connection->getDatabaseName());

        foreach ([
            '0001_01_01_000000_create_users_table.php',
            '2026_12_11_051346_create_personal_access_tokens_table.php',
        ] as $file) {
            (require database_path('migrations/'.$file))->up();
        }
    }

    public function test_login_issues_a_hashed_token_with_two_hour_expiration_and_limited_abilities(): void
    {
        $this->freezeTime();
        $password = Str::random(32);
        $user = User::factory()->create(['role' => UserRole::RecepcionistaCajero, 'password' => $password]);

        $response = $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => $password])
            ->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('expires_in', 7200)
            ->assertJsonPath('user.role', 'recepcionista_cajero')
            ->assertJsonMissingPath('user.password')
            ->assertJsonMissingPath('user.remember_token');

        [$id, $plainToken] = explode('|', $response->json('access_token'), 2);
        $stored = $user->tokens()->findOrFail($id);
        $this->assertSame(hash('sha256', $plainToken), $stored->token);
        $this->assertSame(now()->addHours(2)->timestamp, $stored->expires_at->timestamp);
        $this->assertSame(['profile:read', 'token:revoke', 'clientes:leer', 'clientes:escribir', 'empleados:leer', 'servicios:leer', 'reservaciones:leer', 'reservaciones:escribir', 'comercio:catalogo', 'comercio:leer', 'comercio:operar', 'fidelidad:caja'], $stored->abilities);
        $this->assertGuest('web');

        $this->getJson('/api/v1/me', $this->bearer($response->json('access_token')))
            ->assertOk()->assertJsonPath('user.email', $user->email);
    }

    public function test_wrong_credentials_and_invalid_payload_return_json_without_issuing_tokens(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => Str::random(32)])
            ->assertUnauthorized()->assertJsonPath('message', 'El correo o la contraseña son incorrectos.');
        $this->postJson('/api/v1/login', ['email' => 'incorrecto'])
            ->assertUnprocessable()->assertJsonValidationErrors(['email', 'password']);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_rejects_the_seventh_request_in_a_minute(): void
    {
        $this->freezeTime();

        for ($attempt = 0; $attempt < 6; $attempt++) {
            $this->postJson('/api/v1/login')->assertUnprocessable();
        }

        $this->postJson('/api/v1/login')->assertTooManyRequests();
    }

    public function test_missing_invalid_and_expired_tokens_are_rejected(): void
    {
        $user = User::factory()->create();
        $expired = $user->createToken('expired', ['profile:read'], now()->subMinute())->plainTextToken;

        $this->get('/api/v1/me')->assertUnauthorized()->assertJsonStructure(['message']);
        $this->postJson('/api/v1/logout')->assertUnauthorized();
        $this->getJson('/api/v1/me', $this->bearer('invalid'))->assertUnauthorized();
        $this->getJson('/api/v1/me', $this->bearer($expired))->assertUnauthorized();
    }

    public function test_a_web_session_does_not_replace_the_bearer_token(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $this->actingAs($admin, 'web');

        $this->get('/admin')->assertOk();
        $this->get('/api/v1/me')->assertUnauthorized();
        $this->postJson('/api/v1/logout')->assertUnauthorized();
        $this->assertAuthenticatedAs($admin, 'web');
    }

    public function test_tokens_without_the_required_ability_are_forbidden_even_for_an_admin(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Administrador]);
        $profile = $admin->createToken('profile', ['profile:read']);
        $logout = $admin->createToken('logout', ['token:revoke']);

        $this->postJson('/api/v1/logout', [], $this->bearer($profile->plainTextToken))->assertForbidden();
        $this->getJson('/api/v1/me', $this->bearer($logout->plainTextToken))->assertForbidden();
        $this->assertDatabaseCount('personal_access_tokens', 2);
    }

    public function test_logout_revokes_only_the_presented_token(): void
    {
        $user = User::factory()->create();
        $first = $user->createToken('first', ['profile:read', 'token:revoke']);
        $second = $user->createToken('second', ['profile:read', 'token:revoke']);

        $this->postJson('/api/v1/logout', [], $this->bearer($first->plainTextToken))->assertOk();
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $first->accessToken->id]);
        $this->getJson('/api/v1/me', $this->bearer($first->plainTextToken))->assertUnauthorized();
        $this->getJson('/api/v1/me', $this->bearer($second->plainTextToken))->assertOk();
    }

    public function test_profile_reports_each_existing_role(): void
    {
        foreach (UserRole::cases() as $role) {
            $user = User::factory()->create(['role' => $role]);
            $token = $user->createToken('profile', ['profile:read'])->plainTextToken;

            $this->getJson('/api/v1/me', $this->bearer($token))
                ->assertOk()->assertJsonPath('user.role', $role->value);
        }
    }

    private function bearer(string $token): array
    {
        // El cliente de pruebas reutiliza la aplicación entre peticiones.
        Auth::forgetGuards();
        Auth::shouldUse('web');

        return ['Authorization' => 'Bearer '.$token];
    }
}
