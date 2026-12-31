<?php

namespace App\Models;

use App\Enums\PaymentMethodOption;
use App\Enums\SubmissionStatus;
use Carbon\CarbonInterface;
use Database\Factories\SemesterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;

/**
 * Satu semester beserta pengaturannya. Tepat satu yang aktif, yaitu yang belum berakhir.
 * Kode, awalan nomor bukti, dan waktu berakhir hanya diisi server.
 */
#[Fillable([
    'plafon', 'metode_bayar', 'kas_awal', 'batas_pengajuan', 'jadwal_pengambilan',
    'tempat_pengambilan', 'batas_pengambilan', 'batas_sanggahan', 'kontak',
])]
class Semester extends Model
{
    /** @use HasFactory<SemesterFactory> */
    use HasFactory;

    /** Setelah semester berakhir, tautan kelompok berjalan biasa selama ini. */
    public const TRANSITION_DAYS = 7;

    /** Lewat batas pengambilan ditambah hari ini, uang yang tidak diambil dianggap tidak diminta. */
    public const FORFEIT_DAYS = 7;

    /** Sampai hari ini tautan kelompok masih bisa dibaca, lalu mati. */
    public const READABLE_DAYS = 30;

    protected $attributes = [
        'plafon' => 0,
        'metode_bayar' => 'tunai',
        'kas_awal' => 0,
    ];

    /** Semester yang aktif. Dibuat otomatis hanya untuk database yang masih kosong. */
    public static function current(): self
    {
        return self::query()->where('aktif', 1)->first() ?? self::createFirst();
    }

    /** Semester yang sedang dilihat di panel, dari ?semester=20261. Tanpa itu, yang aktif. */
    public static function viewed(Request $request): self
    {
        $code = $request->input('semester');

        if (blank($code)) {
            return self::current();
        }

        abort_unless(is_string($code) && ctype_digit($code), 404);

        return self::query()->where('kode', $code)->firstOrFail();
    }

    /** Kode untuk tanggal tertentu. Semester ganjil dimulai Agustus dan genap dimulai Februari. */
    public static function codeFor(CarbonInterface $date): int
    {
        return match (true) {
            $date->month >= 8 => $date->year * 10 + 1,
            $date->month === 1 => ($date->year - 1) * 10 + 1,
            default => ($date->year - 1) * 10 + 2,
        };
    }

    /** Contoh: 20262 menjadi "Genap 2026/2027". */
    public static function labelFor(int $code): string
    {
        $year = intdiv($code, 10);

        return ($code % 10 === 1 ? 'Ganjil' : 'Genap')." {$year}/".($year + 1);
    }

    /** Mengunci baris ini. Panggil hanya di dalam transaksi. */
    public function lock(): self
    {
        return self::query()->lockForUpdate()->findOrFail($this->getKey());
    }

    public function label(): string
    {
        return self::labelFor($this->kode);
    }

    public function isActive(): bool
    {
        return $this->berakhir_pada === null;
    }

    /**
     * Tambahan alamat supaya halaman berikutnya tetap di semester yang sama.
     *
     * @return array<string, int>
     */
    public function urlQuery(): array
    {
        return $this->isActive() ? [] : ['semester' => $this->kode];
    }

    /** Batas berlaku sampai akhir hari. Batas yang belum diisi dianggap belum lewat. */
    public function isPast(string $column): bool
    {
        return $this->{$column} !== null && now()->gt($this->{$column}->copy()->endOfDay());
    }

    /**
     * Hari terakhir pembayaran dicatat tanpa alasan. Tidak berubah saat semester berganti, kecuali
     * batasnya belum pernah diisi: tujuh hari sejak semester baru dimulai.
     */
    public function paymentDeadline(): ?CarbonInterface
    {
        return $this->batas_pengambilan ?? ($this->isActive() ? null : $this->endedPlus(self::TRANSITION_DAYS));
    }

    public function isPaymentLate(): bool
    {
        return $this->paymentDeadline() !== null && now()->gt($this->paymentDeadline()->copy()->endOfDay());
    }

    /** Hari terakhir kelompok bisa mengirim sanggahan. */
    public function disputeDeadline(): ?CarbonInterface
    {
        return $this->isActive() ? $this->batas_sanggahan : $this->endedPlus(self::TRANSITION_DAYS)->min($this->batas_sanggahan ?? $this->endedPlus(self::TRANSITION_DAYS));
    }

    /** Kelompok tidak bisa mengirim apa pun lagi lewat tautannya. */
    public function isReadOnly(): bool
    {
        return ! $this->isActive() && now()->gt($this->endedPlus(self::TRANSITION_DAYS)->endOfDay());
    }

    /** Tautan kelompok sudah mati. */
    public function isClosed(): bool
    {
        return ! $this->isActive() && now()->gt($this->endedPlus(self::READABLE_DAYS)->endOfDay());
    }

    /** @return array{unreviewed: int, unpaid: int, forfeited: int} pengajuan yang belum selesai. "forfeited" dianggap tidak diminta */
    public function pending(): array
    {
        $approved = Submission::query()->inSemester($this)->where('status', SubmissionStatus::Disetujui)->get()
            ->each(fn (Submission $submission) => $submission->setRelation('group', (new Group)->setRelation('semester', $this)));
        $forfeited = $approved->filter->isForfeited()->count();

        return [
            'unreviewed' => Submission::query()->inSemester($this)->where('status', SubmissionStatus::Diajukan)->count(),
            'unpaid' => $approved->count() - $forfeited,
            'forfeited' => $forfeited,
        ];
    }

    /** @return HasMany<Group, $this> */
    public function groups(): HasMany
    {
        return $this->hasMany(Group::class);
    }

    /** @return HasMany<CashClosing, $this> */
    public function cashClosings(): HasMany
    {
        return $this->hasMany(CashClosing::class);
    }

    private function endedPlus(int $days): CarbonInterface
    {
        return $this->berakhir_pada->copy()->startOfDay()->addDays($days);
    }

    private static function createFirst(): self
    {
        $semester = new self;
        $semester->kode = self::codeFor(now());
        $semester->awalan_bukti = 'RB-';

        try {
            $semester->save();
        } catch (UniqueConstraintViolationException) {
            // Permintaan lain membuatnya di saat yang sama.
        }

        return self::query()->where('aktif', 1)->firstOrFail();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kode' => 'integer',
            'plafon' => 'integer',
            'metode_bayar' => PaymentMethodOption::class,
            'kas_awal' => 'integer',
            'batas_pengajuan' => 'date',
            'batas_pengambilan' => 'date',
            'batas_sanggahan' => 'date',
            'berakhir_pada' => 'datetime',
        ];
    }
}
