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
        return $usuario->role === UserRole::Administrador;
    }

    public function tarjeta(User $usuario, Cliente $cliente): bool
    {
        return $usuario->role === UserRole::Cliente && $cliente->user_id === $usuario->id;
    }

    public function confirmarBeneficios(User $usuario, Venta $venta): bool
    {
        return $usuario->can('operar', Venta::class) && $usuario->can('view', $venta);
    }
}
