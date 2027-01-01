<?php

namespace App\Support;

use Carbon\CarbonInterface;

/** Tanggal di halaman kelompok. Versi Inggris memakai nama bulan, karena 03/02/2027 bisa dibaca 2 Maret. */
class DateText
{
    /** Contoh: 15/01/2027, atau 15 Jan 2027 dalam bahasa Inggris. */
    public static function date(?CarbonInterface $date): ?string
    {
        return $date?->format(app()->isLocale('en') ? 'j M Y' : 'd/m/Y');
    }

    /** Contoh: 15/01/2027 10:05, atau 15 Jan 2027, 10:05 dalam bahasa Inggris. */
    public static function dateTime(?CarbonInterface $date): ?string
    {
        return $date?->format(app()->isLocale('en') ? 'j M Y, H:i' : 'd/m/Y H:i');
    }
}
