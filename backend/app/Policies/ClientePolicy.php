<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Cliente;
use App\Models\User;

class ClientePolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [UserRole::Administrador, UserRole::RecepcionistaCajero], true);
    }

    public function view(User $user, Cliente $cliente): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Cliente $cliente): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, Cliente $cliente): bool
    {
        return $this->viewTrash($user);
    }

    public function viewTrash(User $user): bool
    {
        return $user->role === UserRole::Administrador;
    }

    public function restore(User $user): bool
    {
        return $this->viewTrash($user);
    }
}
