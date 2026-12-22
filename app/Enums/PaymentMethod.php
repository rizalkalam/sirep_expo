<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** Metode yang benar-benar dipakai pada satu pembayaran. */
enum PaymentMethod: string implements HasLabel
{
    case Tunai = 'tunai';
    case Transfer = 'transfer';

    public function getLabel(): string
    {
        return ucfirst($this->value);
    }
}
