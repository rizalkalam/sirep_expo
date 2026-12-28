<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Submission;
use App\Models\User;

/**
 * Semua panitia aktif boleh memeriksa dan membayar. Larangan membayar pengajuan yang
 * disetujui sendiri (kecuali oleh admin) dijaga oleh StartPayment dan RecordPayment.
 */
class SubmissionPolicy
{
    public function before(User $user): ?bool
    {
        return $user->is_active ? null : false;
    }

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Submission $submission): bool
    {
        return true;
    }

    public function viewBankAccount(User $user, Submission $submission): bool
    {
        return true;
    }

    /** Menyetujui, meminta revisi, menolak, membatalkan persetujuan, dan membuka kembali. */
    public function review(User $user, Submission $submission): bool
    {
        return true;
    }

    public function pay(User $user, Submission $submission): bool
    {
        return true;
    }

    /** Mengirim pesan dan menjawab sanggahan. */
    public function communicate(User $user, Submission $submission): bool
    {
        return true;
    }

    public function export(User $user): bool
    {
        return true;
    }

    public function closeCash(User $user): bool
    {
        return true;
    }

    public function payLate(User $user, Submission $submission): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function voidPayment(User $user, Submission $submission): bool
    {
        return $user->role === UserRole::Admin;
    }

    /** Pengajuan hanya dibuat kelompok, dan tidak diubah atau dihapus dari formulir panel. */
    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Submission $submission): bool
    {
        return false;
    }

    public function delete(User $user, Submission $submission): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
