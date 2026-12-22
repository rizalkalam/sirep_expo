<?php

namespace App\Support;

class Rupiah
{
    /** Contoh: 75000 menjadi Rp75.000. */
    public static function format(int $amount): string
    {
        return ($amount < 0 ? '-' : '').'Rp'.number_format(abs($amount), 0, ',', '.');
    }
}
