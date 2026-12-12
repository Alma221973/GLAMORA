<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class NominaPolicy
{
    public function administrar(User $usuario): bool
    {
        return $usuario->role === UserRole::Administrador;
    }
}
