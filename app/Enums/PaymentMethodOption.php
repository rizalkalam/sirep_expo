<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** Pilihan metode bayar di Pengaturan. */
enum PaymentMethodOption: string implements HasLabel
{
    case Tunai = 'tunai';
    case Transfer = 'transfer';
    case Keduanya = 'keduanya';

    public function getLabel(): string
    {
        return ucfirst($this->value);
    }
}
