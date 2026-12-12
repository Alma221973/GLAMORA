<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Servicio;
use App\Models\User;

class ServicioPolicy
{
    public function manage(User $user): bool
    {
        return $user->role === UserRole::Administrador;
    }

    public function viewAny(User $user): bool
    {
        return in_array($user->role, [UserRole::Administrador, UserRole::RecepcionistaCajero, UserRole::Empleado], true);
    }

    public function view(User $user, Servicio $servicio): bool
    {
        return $this->manage($user) || ($this->viewAny($user) && $servicio->estado === 'activo' && ! $servicio->trashed());
    }
}
