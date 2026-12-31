<?php

namespace Database\Factories;

use App\Enums\PaymentMethodOption;
use App\Models\Semester;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Semester>
 */
class SemesterFactory extends Factory
{
    public function definition(): array
    {
        return [
            'kode' => Semester::codeFor(now()),
            'awalan_bukti' => 'RB-',
            'plafon' => 75000,
            'metode_bayar' => PaymentMethodOption::Keduanya,
            'kas_awal' => 1000000,
            'batas_pengajuan' => today()->addDays(7),
            'jadwal_pengambilan' => 'Senin sampai Jumat, 10.00 sampai 15.00',
            'tempat_pengambilan' => 'Sekretariat panitia',
            'batas_pengambilan' => today()->addDays(14),
            'batas_sanggahan' => today()->addDays(21),
            'kontak' => '081200000000 (Panitia)',
        ];
    }
}
