<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Cliente;
use App\Models\User;
use App\Models\Venta;

class ValoracionServicioPolicy
{
    public function administrar(User $usuario): bool
    {
        return $usuario->permite('fidelidad:administrar');
    }

    public function tarjeta(User $usuario, Cliente $cliente): bool
    {
        return $usuario->role === UserRole::Cliente && $cliente->user_id === $usuario->id;
    }

    public function confirmarBeneficios(User $usuario, Venta $venta): bool
    {
        return $usuario->permite('fidelidad:caja') && $usuario->can('operar', Venta::class) && $usuario->can('view', $venta);
    }
}
