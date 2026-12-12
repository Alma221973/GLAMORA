<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Empleado;
use App\Models\User;

class EmpleadoPolicy
{
    public function manage(User $user): bool
    {
        return $user->role === UserRole::Administrador;
    }

    public function viewAny(User $user): bool
    {
        return $this->manage($user) || $user->role === UserRole::RecepcionistaCajero;
    }

    public function view(User $user, Empleado $empleado): bool
    {
        return $this->manage($user)
            || ($user->role === UserRole::RecepcionistaCajero && $empleado->estado === 'activo');
    }
}
