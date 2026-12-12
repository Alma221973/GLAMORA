<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Servicio;
use App\Models\User;

class ServicioPolicy
{
    public function manage(User $user): bool
    {
        return $user->permite('servicios:administrar');
    }

    public function viewAny(User $user): bool
    {
        return $user->permite('servicios:leer');
    }

    public function view(User $user, Servicio $servicio): bool
    {
        return $this->manage($user) || ($this->viewAny($user) && $servicio->estado === 'activo' && ! $servicio->trashed());
    }
}
