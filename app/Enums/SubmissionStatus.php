<?php

namespace App\Enums;

enum SubmissionStatus: string
{
    case Diajukan = 'diajukan';
    case PerluRevisi = 'perlu_revisi';
    case Ditolak = 'ditolak';
    case Disetujui = 'disetujui';
    case SudahDiambil = 'sudah_diambil';
    case SudahDitransfer = 'sudah_ditransfer';

    public function label(): string
    {
        return match ($this) {
            self::Diajukan => __('Diajukan'),
            self::PerluRevisi => __('Perlu revisi'),
            self::Ditolak => __('Ditolak'),
            self::Disetujui => __('Disetujui'),
            self::SudahDiambil => __('Sudah diambil'),
            self::SudahDitransfer => __('Sudah ditransfer'),
        };
    }

    /** Kelas Tailwind untuk label status, mengikuti docs/Design.md. */
    public function classes(): string
    {
        return match ($this) {
            self::Diajukan => 'bg-[#c1ebe9] text-utama',
            self::PerluRevisi => 'bg-[#f4d35e] text-teks',
            self::Ditolak => 'bg-[#fde7e9] text-bahaya',
            self::Disetujui => 'bg-[#d9f7ed] text-[#00664a]',
            self::SudahDiambil, self::SudahDitransfer => 'bg-[#00c68d] text-teks',
        };
    }
}
