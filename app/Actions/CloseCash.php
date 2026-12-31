<?php

namespace App\Actions;

use App\Exceptions\ActionNotAllowed;
use App\Models\ActivityLog;
use App\Models\CashClosing;
use App\Models\Setting;
use App\Models\Submission;
use App\Models\User;
use App\Support\Recap;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Mencocokkan kas dan tanda terima, kumulatif sampai saat ini, untuk tanggal hari ini.
 * Di hari yang sama kas boleh dihitung ulang. Setiap hitungan tercatat di activity_logs.
 */
class CloseCash
{
    public function handle(User $user, int $cash, int $receipts, ?string $note = null): CashClosing
    {
        Gate::forUser($user)->authorize('closeCash', Submission::class);

        if ($cash < 0 || $receipts < 0) {
            throw new ActionNotAllowed('Kas dan jumlah tanda terima tidak boleh minus.');
        }

        Setting::current();

        return DB::transaction(function () use ($user, $cash, $receipts, $note): CashClosing {
            // Kunci ini juga mencegah dua panitia menutup kas bersamaan.
            $recap = Recap::of(Setting::locked());
            $today = today();

            $closing = CashClosing::query()->whereDate('tanggal', $today)->first() ?? new CashClosing(['tanggal' => $today]);
            $closing->fill([
                'kas_dihitung' => $cash,
                'tanda_terima_dihitung' => $receipts,
                'catatan' => trim((string) $note) ?: null,
            ]);
            $closing->kas_seharusnya = $recap->expectedCash();
            $closing->tanda_terima_seharusnya = $recap->receipts;
            $closing->ditutup_oleh = $user->id;
            $closing->updated_at = now();

            if (! $closing->isBalanced() && $closing->catatan === null) {
                throw new ActionNotAllowed("{$closing->differenceText()}. Hitung lagi, atau isi catatan lalu simpan.");
            }

            $closing->save();

            ActivityLog::create([
                'user_id' => $user->id,
                'aksi' => 'close_cash',
                'alasan' => $closing->catatan,
                'data' => ['cash_closing_id' => $closing->id, ...$closing->only([
                    'kas_seharusnya', 'kas_dihitung', 'tanda_terima_seharusnya', 'tanda_terima_dihitung',
                ])],
            ]);

            return $closing;
        });
    }
}
