<?php

namespace Database\Factories;

use App\Models\CashClosing;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CashClosing>
 */
class CashClosingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tanggal' => today(),
            'kas_seharusnya' => 1000000,
            'kas_dihitung' => 1000000,
            'tanda_terima_seharusnya' => 0,
            'tanda_terima_dihitung' => 0,
            'ditutup_oleh' => User::factory(),
        ];
    }
}
