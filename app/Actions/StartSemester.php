<?php

namespace App\Actions;

use App\Exceptions\ActionNotAllowed;
use App\Models\ActivityLog;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Mengakhiri semester aktif dan memulai yang baru dengan pengaturan yang disalin.
 * Data semester lama tidak diubah. Tenggat dan tautannya dihitung dari berakhir_pada.
 */
class StartSemester
{
    /** Pilihan yang ditawarkan, supaya semester tanpa reimburse bisa dilewati. */
    private const CHOICES = 4;

    public function handle(User $user, int $code): Semester
    {
        Gate::forUser($user)->authorize('create', Semester::class);

        return DB::transaction(function () use ($user, $code): Semester {
            $old = Semester::current()->lock();

            // Klik kedua yang tertahan kunci sampai di sini setelah semesternya berakhir.
            if (! $old->isActive() || ! array_key_exists($code, self::choices($old))) {
                throw new ActionNotAllowed('Semester baru harus setelah semester yang sekarang aktif.');
            }

            $pending = $old->pending();

            $new = $old->replicate(['berakhir_pada', 'aktif']);
            $new->kode = $code;
            $new->awalan_bukti = "RB-{$code}-";

            foreach (['batas_pengajuan', 'batas_pengambilan', 'batas_sanggahan'] as $column) {
                if ($old->isPast($column)) {
                    $new->{$column} = null;
                }
            }

            $old->berakhir_pada = now();
            $old->save();
            $new->save();

            ActivityLog::create([
                'user_id' => $user->id,
                'aksi' => 'start_semester',
                'data' => [
                    'semester_lama' => $old->kode,
                    'semester_baru' => $new->kode,
                    'belum_diperiksa' => $pending['unreviewed'],
                    'belum_dibayar' => $pending['unpaid'] + $pending['forfeited'],
                ],
            ]);

            return $new;
        });
    }

    /** @return array<int, string> kode dan nama semester sesudah semester ini */
    public static function choices(Semester $semester): array
    {
        $codes = [];

        for ($code = $semester->kode; count($codes) < self::CHOICES;) {
            // Sesudah genap (2) adalah ganjil (1) tahun berikutnya.
            $code += $code % 10 === 1 ? 1 : 9;
            $codes[] = $code;
        }

        return Arr::mapWithKeys($codes, fn (int $code): array => [$code => Semester::labelFor($code)]);
    }
}
