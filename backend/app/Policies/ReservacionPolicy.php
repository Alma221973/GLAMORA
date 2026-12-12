<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Reservacion;
use App\Models\User;

class ReservacionPolicy
{
    public function operar(User $user): bool
    {
        return in_array($user->role, [UserRole::Administrador, UserRole::RecepcionistaCajero], true);
    }

    public function administrar(User $user): bool
    {
        return $user->role === UserRole::Administrador;
    }

    public function view(User $user, Reservacion $reservacion): bool
    {
        return match ($user->role) {
            UserRole::Cliente => $reservacion->cliente()->where('user_id', $user->id)->exists(),
            UserRole::Empleado => $reservacion->detalles()->whereHas('empleado', fn ($q) => $q->where('user_id', $user->id))->exists(),
            default => $this->operar($user),
        };
    }
}
