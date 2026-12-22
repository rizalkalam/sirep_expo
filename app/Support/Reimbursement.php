<?php

namespace App\Support;

use InvalidArgumentException;

class Reimbursement
{
    /** Satu-satunya rumus nominal yang diganti panitia. Semua angka dalam rupiah. */
    public static function approvedAmount(int $nominalNota, int $biayaTidakDiganti, int $plafon): int
    {
        if ($nominalNota < 0 || $biayaTidakDiganti < 0 || $plafon < 0) {
            throw new InvalidArgumentException('Nominal tidak boleh negatif.');
        }

        return min(max($nominalNota - $biayaTidakDiganti, 0), $plafon);
    }
}
