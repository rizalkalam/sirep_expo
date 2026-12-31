<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class SemesterPolicy
{
    /** Memulai semester baru. */
    public function create(User $user): bool
    {
        return $this->update($user);
    }

    public function update(User $user): bool
    {
        return $user->is_active && $user->role === UserRole::Admin;
    }
}
