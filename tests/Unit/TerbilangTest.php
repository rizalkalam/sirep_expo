<?php

namespace Tests\Unit;

use App\Support\Terbilang;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TerbilangTest extends TestCase
{
    /** @return array<int, array{int, string}> */
    public static function numbers(): array
    {
        return [
            [0, 'nol'],
            [1, 'satu'],
            [10, 'sepuluh'],
            [11, 'sebelas'],
            [15, 'lima belas'],
            [21, 'dua puluh satu'],
            [100, 'seratus'],
            [111, 'seratus sebelas'],
            [1000, 'seribu'],
            [1100, 'seribu seratus'],
            [11000, 'sebelas ribu'],
            [70000, 'tujuh puluh ribu'],
            [75500, 'tujuh puluh lima ribu lima ratus'],
            [100000, 'seratus ribu'],
            [101000, 'seratus satu ribu'],
            [1000000, 'satu juta'],
            [1001000, 'satu juta seribu'],
            [1250000, 'satu juta dua ratus lima puluh ribu'],
            [2000000001, 'dua miliar satu'],
        ];
    }

    #[DataProvider('numbers')]
    public function test_terbilang(int $number, string $expected): void
    {
        $this->assertSame($expected, Terbilang::make($number));
    }

    public function test_angka_negatif_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Terbilang::make(-1);
    }
}
