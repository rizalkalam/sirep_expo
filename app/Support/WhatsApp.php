<?php

namespace App\Support;

class WhatsApp
{
    /**
     * Tautan chat dengan pesan yang sudah terisi. Nomor diambil dari isian kontak yang bebas,
     * jadi hasilnya null jika isian itu tidak memuat nomor HP.
     */
    public static function link(?string $kontak, string $pesan): ?string
    {
        if (! preg_match('/(?:\+?62[ .-]?|0)8[\d .-]{6,15}\d/', (string) $kontak, $match)) {
            return null;
        }

        $number = preg_replace('/^0/', '62', preg_replace('/\D/', '', $match[0]));

        return "https://wa.me/{$number}?text=".rawurlencode($pesan);
    }
}
