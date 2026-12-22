<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class SettingPolicy
{
    public function update(User $user): bool
    {
        return $user->is_active && $user->role === UserRole::Admin;
    }
}
