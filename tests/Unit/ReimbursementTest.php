<?php

namespace Tests\Unit;

use App\Support\Reimbursement;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ReimbursementTest extends TestCase
{
    /** @return array<string, array{int, int, int, int}> */
    public static function amounts(): array
    {
        return [
            'dipotong biaya yang tidak diganti' => [85000, 15000, 75000, 70000],
            'dibatasi plafon' => [85000, 0, 75000, 75000],
            'di bawah plafon' => [60000, 0, 75000, 60000],
            'tepat plafon' => [75000, 0, 75000, 75000],
            'biaya melebihi nota' => [50000, 60000, 75000, 0],
            'plafon nol' => [85000, 0, 0, 0],
        ];
    }

    #[DataProvider('amounts')]
    public function test_nominal_disetujui(int $nota, int $tidakDiganti, int $plafon, int $expected): void
    {
        $this->assertSame($expected, Reimbursement::approvedAmount($nota, $tidakDiganti, $plafon));
    }

    public function test_biaya_negatif_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Reimbursement::approvedAmount(50000, -10000, 75000);
    }
}
