<?php

namespace App\Support;

use InvalidArgumentException;

class Terbilang
{
    private const WORDS = [
        '', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas',
    ];

    /** Mengubah angka menjadi kata, tanpa akhiran "rupiah". */
    public static function make(int $number): string
    {
        if ($number < 0) {
            throw new InvalidArgumentException('Terbilang tidak menerima angka negatif.');
        }

        return $number === 0 ? 'nol' : self::words($number);
    }

    private static function words(int $n): string
    {
        return match (true) {
            $n < 12 => self::WORDS[$n],
            $n < 20 => self::WORDS[$n - 10].' belas',
            $n < 100 => self::join(self::WORDS[intdiv($n, 10)].' puluh', $n % 10),
            $n < 200 => self::join('seratus', $n - 100),
            $n < 1_000 => self::join(self::WORDS[intdiv($n, 100)].' ratus', $n % 100),
            $n < 2_000 => self::join('seribu', $n - 1_000),
            $n < 1_000_000 => self::join(self::words(intdiv($n, 1_000)).' ribu', $n % 1_000),
            $n < 1_000_000_000 => self::join(self::words(intdiv($n, 1_000_000)).' juta', $n % 1_000_000),
            default => self::join(self::words(intdiv($n, 1_000_000_000)).' miliar', $n % 1_000_000_000),
        };
    }

    private static function join(string $prefix, int $rest): string
    {
        return $rest === 0 ? $prefix : $prefix.' '.self::words($rest);
    }
}
