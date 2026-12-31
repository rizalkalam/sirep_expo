<?php

namespace App\Actions;

use App\Enums\PaymentMethod;
use App\Enums\SubmissionStatus;
use App\Exceptions\ActionNotAllowed;
use App\Models\ActivityLog;
use App\Models\Payment;
use App\Models\Semester;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Hanya mengubah semester yang aktif. Plafon boleh diubah kapan saja. Nominal yang sudah disetujui tersimpan di pengajuannya,
 * jadi plafon baru hanya berlaku untuk persetujuan berikutnya.
 * Kas awal juga boleh diubah kapan saja, dan langsung mengubah kas seharusnya.
 */
class UpdateSettings
{
    /**
     * @param  array<string, mixed>  $data
     * @param  int|null  $seenSemester  kode semester yang tampil saat tombol Simpan ditekan
     */
    public function handle(User $user, array $data, ?string $limitReason = null, ?string $cashReason = null, ?int $seenSemester = null): Semester
    {
        Gate::forUser($user)->authorize('update', Semester::class);
        $semester = Semester::current();

        return DB::transaction(function () use ($user, $data, $limitReason, $cashReason, $seenSemester, $semester): Semester {
            // Kunci yang sama dipakai persetujuan dan tutup kas, jadi nilainya tidak berubah di tengahnya.
            $semester = $semester->lock();

            if (! $semester->isActive() || ($seenSemester !== null && $seenSemester !== $semester->kode)) {
                throw new ActionNotAllowed('Semester baru saja berganti. Periksa lagi pengaturannya sebelum menyimpan.');
            }

            $semester->fill($data);

            if ($semester->isDirty('plafon')) {
                if (blank($limitReason) && self::hasApprovals($semester)) {
                    throw new ActionNotAllowed('Alasan wajib diisi karena sudah ada pengajuan yang disetujui dengan nominal lama.');
                }

                $this->log($user, 'update_settings', $semester, 'plafon', $limitReason);
            }

            if ($semester->isDirty('kas_awal')) {
                if (blank($cashReason) && self::hasCashActivity($semester)) {
                    throw new ActionNotAllowed('Alasan mengubah kas awal wajib diisi karena sudah ada pembayaran tunai atau kas sudah pernah ditutup.');
                }

                $this->log($user, 'update_opening_cash', $semester, 'kas_awal', $cashReason);
            }

            $semester->save();

            return $semester;
        });
    }

    /** Sudah ada kelompok yang nominalnya ditetapkan dengan plafon sekarang atau sebelumnya. */
    public static function hasApprovals(Semester $semester): bool
    {
        return Submission::query()->inSemester($semester)->whereIn('status', [
            SubmissionStatus::Disetujui,
            SubmissionStatus::SudahDiambil,
            SubmissionStatus::SudahDitransfer,
        ])->exists();
    }

    /** Kas awal sudah dipakai untuk membayar tunai atau untuk menutup kas. */
    public static function hasCashActivity(Semester $semester): bool
    {
        return Payment::query()->inSemester($semester)->where('metode', PaymentMethod::Tunai)->exists() || $semester->cashClosings()->exists();
    }

    private function log(User $user, string $action, Semester $semester, string $column, ?string $reason): void
    {
        ActivityLog::create([
            'user_id' => $user->id,
            'aksi' => $action,
            'alasan' => trim((string) $reason) ?: null,
            'data' => ["{$column}_lama" => $semester->getOriginal($column), "{$column}_baru" => $semester->{$column}],
        ]);
    }
}
