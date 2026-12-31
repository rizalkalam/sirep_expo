<?php

namespace App\Models;

use App\Support\Rupiah;
use Database\Factories\CashClosingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Angka "seharusnya" dan penutupnya diisi server, jadi tidak bisa diisi massal. */
#[Fillable(['tanggal', 'kas_dihitung', 'tanda_terima_dihitung', 'catatan'])]
class CashClosing extends Model
{
    /** @use HasFactory<CashClosingFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(fn (CashClosing $closing) => $closing->semester_id ??= Semester::current()->id);
    }

    /** @return BelongsTo<User, $this> */
    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditutup_oleh');
    }

    public function isBalanced(): bool
    {
        return $this->kas_dihitung === $this->kas_seharusnya && $this->tanda_terima_dihitung === $this->tanda_terima_seharusnya;
    }

    /** Contoh: "Kas kurang Rp5.000. Tanda terima lebih 1", atau "Kas dan tanda terima cocok". */
    public function differenceText(): string
    {
        $cash = $this->kas_dihitung - $this->kas_seharusnya;
        $receipts = $this->tanda_terima_dihitung - $this->tanda_terima_seharusnya;

        return implode('. ', array_filter([
            $cash === 0 ? null : 'Kas '.($cash < 0 ? 'kurang ' : 'lebih ').Rupiah::format(abs($cash)),
            $receipts === 0 ? null : 'Tanda terima '.($receipts < 0 ? 'kurang ' : 'lebih ').abs($receipts),
        ])) ?: 'Kas dan tanda terima cocok';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'kas_seharusnya' => 'integer',
            'kas_dihitung' => 'integer',
            'tanda_terima_seharusnya' => 'integer',
            'tanda_terima_dihitung' => 'integer',
        ];
    }
}
