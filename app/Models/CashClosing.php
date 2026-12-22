<?php

namespace App\Models;

use Database\Factories\CashClosingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tanggal', 'kas_dihitung', 'tanda_terima_dihitung', 'catatan'])]
class CashClosing extends Model
{
    /** @use HasFactory<CashClosingFactory> */
    use HasFactory;

    /** @return BelongsTo<User, $this> */
    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditutup_oleh');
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
