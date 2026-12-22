<?php

namespace App\Enums;

/** Pilihan metode bayar di Pengaturan. */
enum PaymentMethodOption: string
{
    case Tunai = 'tunai';
    case Transfer = 'transfer';
    case Keduanya = 'keduanya';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
