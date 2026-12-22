<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Panitia = 'panitia';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
