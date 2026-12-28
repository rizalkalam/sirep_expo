<?php

namespace App\Actions;

use App\Enums\SubmissionStatus;
use App\Exceptions\ActionNotAllowed;
use App\Models\Setting;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UpdateSettings
{
    /** @param  array<string, mixed>  $data */
    public function handle(User $user, array $data): Setting
    {
        Gate::forUser($user)->authorize('update', Setting::class);
        Setting::current();

        return DB::transaction(function () use ($data): Setting {
            // Kunci yang sama dipakai persetujuan, jadi plafon tidak berubah di tengahnya.
            $setting = Setting::locked();
            $setting->fill($data);

            if ($setting->isDirty('plafon') && self::isPlafonLocked()) {
                throw new ActionNotAllowed('Maksimal diganti terkunci karena sudah ada pengajuan yang disetujui atau dibayar.');
            }

            $setting->save();

            return $setting;
        });
    }

    public static function isPlafonLocked(): bool
    {
        return Submission::query()->whereIn('status', [
            SubmissionStatus::Disetujui,
            SubmissionStatus::SudahDiambil,
            SubmissionStatus::SudahDitransfer,
        ])->exists();
    }
}
