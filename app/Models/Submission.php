<?php

namespace App\Models;

use App\Enums\SubmissionStatus;
use Database\Factories\SubmissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Status, nominal disetujui, serta kolom persetujuan dan proses bayar sengaja
 * tidak bisa diisi massal. Semuanya hanya diubah oleh kelas aksi di app/Actions.
 */
#[Fillable([
    'judul_poster', 'perwakilan_nama', 'perwakilan_nim', 'whatsapp', 'tanggal_cetak', 'percetakan',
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
