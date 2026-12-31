<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Nominal, pembayar, dan waktu bayar ditentukan server, jadi tidak bisa diisi massal. */
#[Fillable(['metode', 'nota_asli_diterima', 'pengambil_nama', 'pengambil_nim', 'is_pengganti', 'alasan_telat'])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    protected $attributes = [
        'is_pengganti' => false,
        'nota_asli_diterima' => false,
    ];

    /** @param  Builder<$this>  $query */
    public function scopeInSemester(Builder $query, Semester $semester): void
    {
        $query->whereRelation('submission.group', 'semester_id', $semester->id);
    }

    /** @return BelongsTo<Submission, $this> */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    /** @return BelongsTo<User, $this> */
    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibayar_oleh');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metode' => PaymentMethod::class,
            'nominal' => 'integer',
            'dibayar_pada' => 'datetime',
            'is_pengganti' => 'boolean',
            'nota_asli_diterima' => 'boolean',
        ];
    }
}
