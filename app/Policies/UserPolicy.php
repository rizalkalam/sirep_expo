<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

/** Akun hanya dikelola admin. Akun tidak dihapus, hanya dinonaktifkan, supaya riwayat tetap utuh. */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->role === UserRole::Admin;
    }

    public function view(User $user, User $account): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, User $account): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, User $account): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
