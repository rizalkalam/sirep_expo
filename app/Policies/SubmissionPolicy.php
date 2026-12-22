<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Submission;
use App\Models\User;

class SubmissionPolicy
{
    public function before(User $user): ?bool
    {
        return $user->is_active ? null : false;
    }

    /** Menyetujui, meminta revisi, menolak, membatalkan persetujuan, dan membuka kembali. */
    public function review(User $user, Submission $submission): bool
    {
        return in_array($user->role, [UserRole::Admin, UserRole::Verifikator], true);
    }

    public function pay(User $user, Submission $submission): bool
    {
        return in_array($user->role, [UserRole::Admin, UserRole::Bendahara], true);
    }

    public function payLate(User $user, Submission $submission): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function voidPayment(User $user, Submission $submission): bool
    {
        return $user->role === UserRole::Admin;
    }
}
