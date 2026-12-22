<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Group;
use App\Models\User;

/** Kelompok hanya dikelola admin. */
class GroupPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->role === UserRole::Admin;
    }

    public function view(User $user, Group $group): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Group $group): bool
    {
        return $this->viewAny($user);
    }

    /** Kelompok yang sudah mengajukan tidak bisa dihapus. */
    public function delete(User $user, Group $group): bool
    {
        return $this->viewAny($user) && ! $group->submission()->exists();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
