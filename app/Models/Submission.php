<?php

namespace App\Models;

use App\Enums\SubmissionStatus;
use Carbon\CarbonInterface;
use Database\Factories\SubmissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/**
 * Status, nominal disetujui, serta kolom persetujuan dan proses bayar sengaja
 * tidak bisa diisi massal. Semuanya hanya diubah oleh kelas aksi di app/Actions.
 * Perwakilan disalin dari data kelompok yang didaftarkan panitia, bukan dari formulir.
 */
#[Fillable([
    'judul_poster', 'whatsapp', 'tanggal_cetak', 'percetakan', 'nomor_nota',
    'nominal_nota', 'bank', 'no_rekening', 'pemilik_rekening',
])]
#[Hidden(['no_rekening'])]
class Submission extends Model
{
    /** @use HasFactory<SubmissionFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => 'diajukan',
        'biaya_tidak_diganti' => 0,
    ];

    /** @param  Builder<$this>  $query */
    public function scopeInSemester(Builder $query, Semester $semester): void
    {
        $query->whereRelation('group', 'semester_id', $semester->id);
    }

    /** @return BelongsTo<Group, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    /** @return HasOne<Payment, $this> */
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    /** @return HasMany<Dispute, $this> */
    public function disputes(): HasMany
    {
        return $this->hasMany(Dispute::class);
    }

    /** @return HasMany<ActivityLog, $this> */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** @return BelongsTo<User, $this> */
    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processing_by');
    }

    /**
     * Pengajuan lain yang kemungkinan memakai nota yang sama: file fotonya persis sama
     * atau nomor notanya sama. Percetakan sengaja tidak ikut dibandingkan karena
     * penulisannya mudah berbeda. Hasilnya hanya peringatan untuk diperiksa panitia.
     *
     * @return Builder<Submission>
     */
    public function suspectedDuplicates(): Builder
    {
        return self::query()
            ->whereKeyNot($this->getKey())
            ->where(fn (Builder $query) => $query
                ->where('nota_hash', $this->nota_hash)
                ->when(filled($this->nomor_nota), fn (Builder $query) => $query->orWhere('nomor_nota', $this->nomor_nota)));
    }

    /**
     * Hari terakhir sebelum uangnya dianggap tidak diminta. Kosong jika batas pengambilan belum diisi,
     * atau jika baru disetujui setelah batas itu lewat, karena kelompok belum sempat mengambil.
     */
    public function forfeitDeadline(): ?CarbonInterface
    {
        $deadline = $this->group->semester->paymentDeadline();

        if ($deadline === null || $this->approved_at?->gt($deadline->copy()->endOfDay())) {
            return null;
        }

        return $deadline->copy()->addDays(Semester::FORFEIT_DAYS);
    }

    /** Hanya penanda. Statusnya tetap disetujui, dan masih bisa dibayar dengan alasan. */
    public function isForfeited(): bool
    {
        $deadline = $this->status === SubmissionStatus::Disetujui ? $this->forfeitDeadline() : null;

        return $deadline !== null && now()->gt($deadline->copy()->endOfDay());
    }

    /** Plafon yang berlaku saat pengajuan ini disetujui. Bisa berbeda dari Pengaturan sekarang. */
    public function approvedLimit(): ?int
    {
        if ($this->nominal_disetujui === null) {
            return null;
        }

        $data = $this->activityLogs->where('aksi', 'approve_claim')->sortBy('id')->last()?->data;

        return $data['maksimal_diganti'] ?? $data['plafon'] ?? null;
    }

    /** @return Attribute<string|null, string|null> */
    protected function nomorNota(): Attribute
    {
        return Attribute::set(fn (?string $value): ?string => Str::squish((string) $value) ?: null);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_cetak' => 'date',
            'nominal_nota' => 'integer',
            'biaya_tidak_diganti' => 'integer',
            'nominal_disetujui' => 'integer',
            'status' => SubmissionStatus::class,
            'no_rekening' => 'encrypted',
            'setuju_aturan_pada' => 'datetime',
            'approved_at' => 'datetime',
            'processing_at' => 'datetime',
        ];
    }
}
