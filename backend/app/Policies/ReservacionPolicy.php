<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Reservacion;
use App\Models\User;

class ReservacionPolicy
{
    public function operar(User $user): bool
    {
        return $user->permite('reservaciones:escribir') && $user->role !== UserRole::Cliente;
    }

    public function administrar(User $user): bool
    {
        return $user->permite('reservaciones:administrar');
    }

    public function view(User $user, Reservacion $reservacion): bool
    {
        return match ($user->role) {
            UserRole::Cliente => $reservacion->cliente()->where('user_id', $user->id)->exists(),
            UserRole::Empleado => $reservacion->detalles()->whereHas('empleado', fn ($q) => $q->where('user_id', $user->id))->exists(),
            default => $user->permite('reservaciones:leer'),
        };
    }
}
