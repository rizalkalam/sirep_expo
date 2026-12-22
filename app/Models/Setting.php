<?php

namespace App\Models;

use App\Enums\PaymentMethodOption;
use Database\Factories\SettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'plafon', 'metode_bayar', 'kas_awal', 'batas_pengajuan', 'jadwal_pengambilan',
    'tempat_pengambilan', 'batas_pengambilan', 'batas_sanggahan', 'kontak',
])]
class Setting extends Model
{
    /** @use HasFactory<SettingFactory> */
    use HasFactory;

    public $incrementing = false;

    protected $attributes = [
        'id' => 1,
        'plafon' => 0,
        'metode_bayar' => 'tunai',
        'kas_awal' => 0,
    ];

    /** Mengambil satu-satunya baris pengaturan, dan membuatnya jika belum ada. */
    public static function current(): self
    {
        return self::query()->firstOrCreate(['id' => 1]);
    }

    /** Mengunci baris pengaturan. Panggil hanya di dalam transaksi, setelah current(). */
    public static function locked(): self
    {
        return self::query()->lockForUpdate()->findOrFail(1);
    }

    /** Batas berlaku sampai akhir hari. Batas yang belum diisi dianggap belum lewat. */
    public function isPast(string $column): bool
    {
        return $this->{$column} !== null && now()->gt($this->{$column}->copy()->endOfDay());
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'plafon' => 'integer',
            'metode_bayar' => PaymentMethodOption::class,
            'kas_awal' => 'integer',
            'batas_pengajuan' => 'date',
            'batas_pengambilan' => 'date',
            'batas_sanggahan' => 'date',
        ];
    }
}
