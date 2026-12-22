<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum SubmissionStatus: string implements HasColor, HasLabel
{
    case Diajukan = 'diajukan';
    case PerluRevisi = 'perlu_revisi';
    case Ditolak = 'ditolak';
    case Disetujui = 'disetujui';
    case SudahDiambil = 'sudah_diambil';
    case SudahDitransfer = 'sudah_ditransfer';

    public function getLabel(): string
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

    public function getColor(): string
    {
        return match ($this) {
            self::PerluRevisi => 'warning',
            self::Ditolak => 'danger',
            self::Disetujui => 'success',
            default => 'primary',
        };
    }
}
