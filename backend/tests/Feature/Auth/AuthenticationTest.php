<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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

        $migration = require database_path('migrations/0001_01_01_000000_create_users_table.php');
        $migration->up();
    }

    public function test_guest_can_see_login_but_is_redirected_from_admin(): void
    {
        $this->get(route('home'))->assertOk();
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk()->assertSee('name="_token"', false);
    }

    public function test_valid_credentials_regenerate_session_and_open_admin_dashboard(): void
    {
        $password = Str::random(32);
        $user = $this->createUser(UserRole::Administrador, $password);
        $this->assertNotSame($password, $user->password);
        $this->assertTrue(Hash::check($password, $user->password));

        $this->withSession(['marker' => 'before-login']);
        $previousId = session()->getId();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => $password])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($previousId, session()->getId());
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Panel administrativo');
        $this->get(route('login'))->assertRedirect(route('home'));
    }

    public function test_invalid_credentials_show_a_generic_error_and_preserve_only_email(): void
    {
        $user = $this->createUser(UserRole::Administrador, Str::random(32));

        $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => Str::random(32),
        ])->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'El correo o la contraseña son incorrectos.'])
            ->assertSessionHas('_old_input', ['email' => $user->email]);

        $this->assertGuest();
    }

    public function test_invalid_email_and_missing_password_are_rejected(): void
    {
        $this->from(route('login'))->post(route('login.store'), ['email' => 'invalido'])
            ->assertRedirect(route('login'))->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest();
    }

    public function test_seventh_login_attempt_within_the_minute_is_throttled(): void
    {
        $credentials = ['email' => 'inexistente@example.test', 'password' => Str::random(32)];

        for ($attempt = 0; $attempt < 6; $attempt++) {
            $this->from(route('login'))->post(route('login.store'), $credentials)
                ->assertSessionHasErrors('email');
        }

        $this->post(route('login.store'), $credentials)->assertTooManyRequests();
        $this->assertGuest();
    }

    public function test_logout_requires_post_and_replaces_session_id_and_csrf_token(): void
    {
        $user = $this->createUser(UserRole::Administrador, Str::random(32));
        $this->actingAs($user)->withSession(['marker' => 'private', '_token' => Str::random(40)]);
        $this->get(route('logout'))->assertMethodNotAllowed();
        $this->assertAuthenticatedAs($user);

        $previousId = session()->getId();
        $previousToken = session()->token();

        $this->post(route('logout'))->assertRedirect(route('login'))->assertSessionMissing('marker');

        $this->assertGuest();
        $this->assertNotSame($previousId, session()->getId());
        $this->assertNotSame($previousToken, session()->token());
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_other_roles_cannot_access_admin(): void
    {
        foreach ([UserRole::RecepcionistaCajero, UserRole::Empleado, UserRole::Cliente] as $role) {
            $user = $this->createUser($role, Str::random(32));

            $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
        }
    }

    public function test_client_can_log_in_without_gaining_access_to_admin(): void
    {
        $password = Str::random(32);
        $user = $this->createUser(UserRole::Cliente, $password);

        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => $password,
            'role' => UserRole::Administrador->value,
        ])->assertRedirect(route('cuenta'));
        $this->get('/')->assertRedirect(route('cuenta'));

        $this->assertAuthenticatedAs($user);
        $this->get(route('admin.dashboard'))->assertForbidden();
    }

    private function createUser(UserRole $role, string $password): User
    {
        return User::factory()->create(['role' => $role, 'password' => $password]);
    }
}
