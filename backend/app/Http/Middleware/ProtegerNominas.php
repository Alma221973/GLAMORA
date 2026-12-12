<?php

namespace App\Http\Middleware;

use App\Models\Nomina;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class ProtegerNominas
{
    public function handle(Request $solicitud, Closure $siguiente): Response
    {
        Gate::authorize('administrar', Nomina::class);
        if ($solicitud->is('api/*')) {
            abort_unless($solicitud->user()->tokenCan('nominas:administrar'), 403);
        }

        $respuesta = $siguiente($solicitud);
        $respuesta->headers->set('Cache-Control', 'private, no-store');

        return $respuesta;
    }
}
