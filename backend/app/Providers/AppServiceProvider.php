<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::before(fn (User $user) => $user->habilitado() ? null : false);
        Gate::define('trabajo', fn (User $user) => $user->role !== UserRole::Cliente && $user->permisos() !== []);
        Gate::define('access-admin', fn (User $user): bool => $user->role === UserRole::Administrador);
        Gate::define('reservar-en-linea', fn (User $user): bool => $user->role === UserRole::Cliente);
        Gate::define('ver-agenda-interna', fn (User $user): bool => $user->role !== UserRole::Cliente && $user->permite('reservaciones:leer'));

        RateLimiter::for('api-login', fn (Request $request) => Limit::perMinute(6)->by($request->ip()));
        RateLimiter::for('api-authenticated', fn (Request $request) => Limit::perMinute(60)->by($request->user()->getAuthIdentifier()));
    }
}
