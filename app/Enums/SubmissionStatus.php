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
            self::Diajukan => 'Diajukan',
            self::PerluRevisi => 'Perlu revisi',
            self::Ditolak => 'Ditolak',
            self::Disetujui => 'Disetujui',
            self::SudahDiambil => 'Sudah diambil',
            self::SudahDitransfer => 'Sudah ditransfer',
        };
    }

    /** Kelas Tailwind untuk label status, mengikuti Design.md. */
    public function classes(): string
    {
        return match ($this) {
            self::Diajukan => 'bg-[#e3ebfa] text-utama',
            self::PerluRevisi => 'bg-[#fdf3c7] text-[#7a4b00]',
            self::Ditolak => 'bg-[#fde8e8] text-[#a61b1b]',
            self::Disetujui => 'bg-[#dcfce7] text-[#166534]',
            self::SudahDiambil, self::SudahDitransfer => 'bg-utama text-white',
        };
    }
}
