<?php

namespace App\Actions;

use App\Enums\PaymentMethodOption;
use App\Enums\SubmissionStatus;
use App\Enums\UserRole;
use App\Exceptions\ActionNotAllowed;
use App\Models\ActivityLog;
use App\Models\Group;
use App\Models\Semester;
use App\Models\Submission;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Dasar semua kelas aksi: hak akses, kunci baris, pemeriksaan status awal, dan riwayat. */
abstract class ClaimAction
{
    /** Lama satu proses bayar mengunci pengajuan dari panitia lain. */
    public const PROCESSING_MINUTES = 15;

    protected function authorize(User $user, string $ability, Submission $submission): void
    {
        Gate::forUser($user)->authorize($ability, $submission);
    }

    /**
     * Menjalankan perubahan pada baris yang dikunci, setelah memastikan status awalnya.
     *
     * @param  list<SubmissionStatus>  $from
     * @param  Closure(Submission): void  $change
     */
    protected function onLocked(Submission $submission, array $from, Closure $change): Submission
    {
        return DB::transaction(function () use ($submission, $from, $change): Submission {
            $locked = Submission::query()->lockForUpdate()->findOrFail($submission->getKey());

            if (! in_array($locked->status, $from, true)) {
                throw new ActionNotAllowed(
                    "Aksi ini tidak bisa dilakukan karena pengajuan {$locked->no_bukti} sudah berstatus {$locked->status->label()}."
                );
            }

            $change($locked);

            return $locked;
        }, attempts: 3);
    }

    /**
     * Menyimpan perubahan beserta status baru, lalu menulis riwayat.
     *
     * @param  array<string, mixed>|null  $data
     */
    protected function moveTo(
        Submission $submission,
        SubmissionStatus $status,
        ?User $user,
        ?string $reason = null,
        ?array $data = null,
    ): void {
        $previous = $submission->exists ? $submission->status : null;
        $submission->status = $status;
        $submission->save();

        ActivityLog::create([
            'submission_id' => $submission->id,
            'user_id' => $user?->id,
            'aksi' => Str::snake(class_basename($this)),
            'status_lama' => $previous,
            'status_baru' => $status,
            'alasan' => $reason,
            'data' => $data,
        ]);
    }

    protected function requireReason(string $reason): string
    {
        $reason = trim($reason);

        return $reason !== '' ? $reason : throw new ActionNotAllowed('Alasan wajib diisi.');
    }

    protected function requireFile(?string $path, string $label): string
    {
        if (blank($path) || ! Storage::disk('local')->exists($path)) {
            throw new ActionNotAllowed("{$label} wajib diunggah.");
        }

        return $path;
    }

    /**
     * Mengisi data dari formulir kelompok dan memeriksa data rekening sesuai metode bayar.
     *
     * @param  array<string, mixed>  $data
     */
    protected function fillClaim(Submission $submission, array $data, Semester $semester): void
    {
        $submission->fill($data);

        if ($submission->nominal_nota <= 0) {
            throw new ActionNotAllowed('Nominal pada nota harus lebih dari 0.');
        }

        $columns = ['bank', 'no_rekening', 'pemilik_rekening'];

        if ($semester->metode_bayar === PaymentMethodOption::Tunai) {
            $submission->fill(array_fill_keys($columns, null));

            return;
        }

        $filled = count(array_filter($columns, fn (string $column): bool => filled($submission->{$column})));
        $isOptional = $semester->metode_bayar === PaymentMethodOption::Keduanya;

        if ($filled !== 3 && ! ($isOptional && $filled === 0)) {
            throw new ActionNotAllowed('Nama bank, nomor rekening, dan nama pemilik wajib diisi lengkap.');
        }
    }

    /** Setelah masa peralihan, tautan kelompok semester lama hanya bisa dibaca. */
    protected function ensureLinkWritable(Semester $semester): void
    {
        if ($semester->isReadOnly()) {
            throw new ActionNotAllowed('Semester ini sudah ditutup, jadi halaman ini hanya bisa dibaca. Hubungi panitia.');
        }
    }

    /** Perwakilan selalu dari daftar panitia, supaya pemegang tautan tidak bisa mengaku sebagai perwakilan. */
    protected function fillRepresentative(Submission $submission, Group $group): void
    {
        if (blank($group->perwakilan_nama) || blank($group->perwakilan_nim)) {
            throw new ActionNotAllowed('Perwakilan kelompok ini belum didaftarkan. Hubungi panitia.');
        }

        $submission->perwakilan_nama = $group->perwakilan_nama;
        $submission->perwakilan_nim = $group->perwakilan_nim;
    }

    /** Panitia yang menyetujui tidak boleh membayar pengajuan yang sama. Admin boleh, dan RecordPayment mencatatnya. */
    protected function ensureNotApprover(Submission $submission, User $user): void
    {
        if ($submission->approved_by === $user->id && $user->role !== UserRole::Admin) {
            throw new ActionNotAllowed('Anda yang menyetujui pengajuan ini, jadi pembayarannya harus dilakukan panitia lain.');
        }
    }

    protected function hashOf(string $path): string
    {
        return hash_file('sha256', Storage::disk('local')->path($path));
    }

    protected function isBeingProcessed(Submission $submission): bool
    {
        return $submission->processing_by !== null
            && $submission->processing_at?->gt(now()->subMinutes(self::PROCESSING_MINUTES));
    }

    protected function clearProcessing(Submission $submission): void
    {
        $submission->processing_by = null;
        $submission->processing_at = null;
    }

    protected function clearApproval(Submission $submission): void
    {
        $submission->nominal_disetujui = null;
        $submission->approved_by = null;
        $submission->approved_at = null;
    }
}
