<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum UserRole: string implements HasLabel
{
    case Admin = 'admin';
    case Verifikator = 'verifikator';
    case Bendahara = 'bendahara';
    case Pencatat = 'pencatat';

    public function getLabel(): string
    {
        return ucfirst($this->value);
    }
}
