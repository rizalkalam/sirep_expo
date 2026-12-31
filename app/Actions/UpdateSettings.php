<?php

namespace App\Actions;

use App\Enums\PaymentMethod;
use App\Enums\SubmissionStatus;
use App\Exceptions\ActionNotAllowed;
use App\Models\ActivityLog;
use App\Models\CashClosing;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Plafon boleh diubah kapan saja. Nominal yang sudah disetujui tersimpan di pengajuannya,
 * jadi plafon baru hanya berlaku untuk persetujuan berikutnya.
 * Kas awal juga boleh diubah kapan saja, dan langsung mengubah kas seharusnya.
 */
class UpdateSettings
{
    /** @param  array<string, mixed>  $data */
    public function handle(User $user, array $data, ?string $limitReason = null, ?string $cashReason = null): Setting
    {
        Gate::forUser($user)->authorize('update', Setting::class);
        Setting::current();

        return DB::transaction(function () use ($user, $data, $limitReason, $cashReason): Setting {
            // Kunci yang sama dipakai persetujuan dan tutup kas, jadi nilainya tidak berubah di tengahnya.
            $setting = Setting::locked();
            $setting->fill($data);

            if ($setting->isDirty('plafon')) {
                if (blank($limitReason) && self::hasApprovals()) {
                    throw new ActionNotAllowed('Alasan wajib diisi karena sudah ada pengajuan yang disetujui dengan nominal lama.');
                }

                $this->log($user, 'update_settings', $setting, 'plafon', $limitReason);
            }

            if ($setting->isDirty('kas_awal')) {
                if (blank($cashReason) && self::hasCashActivity()) {
                    throw new ActionNotAllowed('Alasan mengubah kas awal wajib diisi karena sudah ada pembayaran tunai atau kas sudah pernah ditutup.');
                }

                $this->log($user, 'update_opening_cash', $setting, 'kas_awal', $cashReason);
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

    /** Kas awal sudah dipakai untuk membayar tunai atau untuk menutup kas. */
    public static function hasCashActivity(): bool
    {
        return Payment::query()->where('metode', PaymentMethod::Tunai)->exists() || CashClosing::query()->exists();
    }

    private function log(User $user, string $action, Setting $setting, string $column, ?string $reason): void
    {
        ActivityLog::create([
            'user_id' => $user->id,
            'aksi' => $action,
            'alasan' => trim((string) $reason) ?: null,
            'data' => ["{$column}_lama" => $setting->getOriginal($column), "{$column}_baru" => $setting->{$column}],
        ]);
    }
}
