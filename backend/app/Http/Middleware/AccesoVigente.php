<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AccesoVigente
{
    public function handle(Request $request, Closure $next)
    {
        $usuario = $request->user();
        if (! $usuario) {
            return $next($request);
        }
        if ($request->is('api/*')) {
            abort_unless($usuario->habilitado(), 401);

            return $next($request);
        }

        $version = $usuario->versionAcceso();
        $clave = 'version_acceso.'.$usuario->id;
        if (! $usuario->habilitado() || $request->session()->get($clave, $version) !== $version) {
            Auth::guard('web')->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', 'Tu acceso cambió. Inicia sesión de nuevo.');
        }
        $request->session()->put($clave, $version);

        return $next($request);
    }
}
