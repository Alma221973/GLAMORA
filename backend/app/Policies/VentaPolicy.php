<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\Venta;

class VentaPolicy
{
    public function operar(User $user): bool
    {
        return $user->permite('comercio:operar');
    }

    public function administrar(User $user): bool
    {
        return $user->permite('comercio:administrar');
    }

    public function view(User $user, Venta $venta): bool
    {
        return match ($user->role) {
            UserRole::Administrador => true,
            UserRole::RecepcionistaCajero => $venta->created_by === $user->id,
            UserRole::Cliente => $venta->estado !== 'borrador' && $venta->cliente()->whereNull('deleted_at')->where('user_id', $user->id)->exists(),
            default => $this->administrar($user) || ($this->operar($user) && $venta->created_by === $user->id),
        };
    }
}
