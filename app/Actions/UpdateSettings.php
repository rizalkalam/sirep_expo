<?php

namespace App\Actions;

use App\Enums\SubmissionStatus;
use App\Exceptions\ActionNotAllowed;
use App\Models\ActivityLog;
use App\Models\Setting;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Plafon boleh diubah kapan saja. Nominal yang sudah disetujui tersimpan di pengajuannya,
 * jadi plafon baru hanya berlaku untuk persetujuan berikutnya.
 */
class UpdateSettings
{
    /** @param  array<string, mixed>  $data */
    public function handle(User $user, array $data, ?string $reason = null): Setting
    {
        Gate::forUser($user)->authorize('update', Setting::class);
        Setting::current();

        return DB::transaction(function () use ($user, $data, $reason): Setting {
            // Kunci yang sama dipakai persetujuan, jadi plafon tidak berubah di tengahnya.
            $setting = Setting::locked();
            $previous = $setting->plafon;
            $setting->fill($data);

            if ($setting->isDirty('plafon')) {
                $reason = trim((string) $reason);

                if ($reason === '' && self::hasApprovals()) {
                    throw new ActionNotAllowed('Alasan wajib diisi karena sudah ada pengajuan yang disetujui dengan nominal lama.');
                }

                ActivityLog::create([
                    'user_id' => $user->id,
                    'aksi' => 'update_settings',
                    'alasan' => $reason ?: null,
                    'data' => ['plafon_lama' => $previous, 'plafon_baru' => $setting->plafon],
                ]);
            }

            $setting->save();

            return $setting;
        });
    }

    /** Sudah ada kelompok yang nominalnya ditetapkan dengan plafon sekarang atau sebelumnya. */
    public static function hasApprovals(): bool
    {
        return Submission::query()->whereIn('status', [
            SubmissionStatus::Disetujui,
            SubmissionStatus::SudahDiambil,
            SubmissionStatus::SudahDitransfer,
        ])->exists();
    }
}
