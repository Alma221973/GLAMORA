<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Cliente;
use App\Models\User;

class ClientePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->permite('clientes:leer');
    }

    public function view(User $user, Cliente $cliente): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->permite('clientes:escribir');
    }

    public function update(User $user, Cliente $cliente): bool
    {
        return $user->permite('clientes:escribir');
    }

    public function delete(User $user, Cliente $cliente): bool
    {
        return $this->viewTrash($user);
    }

    public function viewTrash(User $user): bool
    {
        return $user->permite('clientes:administrar');
    }

    public function restore(User $user): bool
    {
        return $this->viewTrash($user);
    }
}
