<?php

namespace App\Policies;

use App\Models\Aprendiz;
use App\Models\User;

class AprendizPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return in_array($user->role, User::ROLES, true);
    }

    public function view(User $user, Aprendiz $aprendiz): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['admin', 'instructor'], true);
    }

    public function update(User $user, Aprendiz $aprendiz): bool
    {
        return in_array($user->role, ['admin', 'instructor'], true);
    }

    public function delete(User $user, Aprendiz $aprendiz): bool
    {
        return $user->isAdmin();
    }
}
