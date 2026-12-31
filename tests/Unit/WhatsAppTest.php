<?php

namespace Tests\Unit;

use App\Support\WhatsApp;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class WhatsAppTest extends TestCase
{
    #[DataProvider('kontak')]
    public function test_nomor_diambil_dari_isian_kontak(?string $kontak, ?string $expected): void
    {
        $this->assertSame($expected, WhatsApp::link($kontak, 'Halo, apa kabar?'));
    }

    public static function kontak(): array
    {
        $link = 'https://wa.me/6281234567890?text=Halo%2C%20apa%20kabar%3F';

        return [
            'awalan 08' => ['081234567890 (WhatsApp)', $link],
            'awalan +62 dan strip' => ['Dewi +62 812-3456-7890', $link],
            // Nomor terpendek yang diterima formulir pengajuan.
            'nomor pendek' => ['081234567', 'https://wa.me/6281234567?text=Halo%2C%20apa%20kabar%3F'],
            'tanpa nomor' => ['Sekretariat lantai 2', null],
            'kosong' => [null, null],
        ];
    }
}
