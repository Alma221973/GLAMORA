<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Empleado;
use App\Models\User;

class EmpleadoPolicy
{
    public function manage(User $user): bool
    {
        return $user->permite('empleados:administrar');
    }

    public function viewAny(User $user): bool
    {
        return $this->manage($user) || $user->permite('empleados:leer');
    }

    public function view(User $user, Empleado $empleado): bool
    {
        return $this->manage($user)
            || ($user->permite('empleados:leer') && $empleado->estado === 'activo');
    }
}
