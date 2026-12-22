<?php

namespace App\Enums;

/** Metode yang benar-benar dipakai pada satu pembayaran. */
enum PaymentMethod: string
{
    case Tunai = 'tunai';
    case Transfer = 'transfer';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
