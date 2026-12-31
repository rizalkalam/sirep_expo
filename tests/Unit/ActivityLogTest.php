<?php

namespace Tests\Unit;

use App\Models\ActivityLog;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Riwayat ditampilkan sebagai kalimat, bukan nama aksi atau JSON mentah. */
class ActivityLogTest extends TestCase
{
    public function test_semua_kelas_aksi_punya_judul(): void
    {
        foreach (glob(app_path('Actions/*.php')) as $file) {
            $class = basename($file, '.php');

            if ($class === 'ClaimAction') {
                continue;
            }

            $this->assertArrayHasKey(str($class)->snake()->value(), ActivityLog::TITLES);
        }
    }

    /** @param  array<string, mixed>|null  $data */
    #[DataProvider('logs')]
    public function test_rincian_riwayat(?array $data, array $expected): void
    {
        $this->assertSame($expected, (new ActivityLog(['aksi' => 'x', 'data' => $data]))->details());
    }

    /** @return array<string, array{array<string, mixed>|null, array<string, string>}> */
    public static function logs(): array
    {
        return [
            'tanpa data' => [null, []],
            'disetujui' => [
                ['nominal_nota' => 85000, 'biaya_tidak_diganti' => 15000, 'maksimal_diganti' => 75000, 'nominal_disetujui' => 70000],
                ['Nominal nota' => 'Rp85.000', 'Biaya tidak diganti' => 'Rp15.000', 'Maksimal diganti' => 'Rp75.000', 'Nominal disetujui' => 'Rp70.000'],
            ],
            // Riwayat sebelum 28 Des 2026 memakai kunci "plafon".
            'disetujui, catatan lama' => [['plafon' => 75000], ['Maksimal diganti' => 'Rp75.000']],
            'persetujuan dibatalkan' => [
                ['nominal_disetujui_lama' => 70000, 'approved_by_lama' => 3],
                ['Nominal yang dibatalkan' => 'Rp70.000'],
            ],
            'maksimal diganti diubah' => [
                ['plafon_lama' => 0, 'plafon_baru' => 100000],
                ['Nominal lama' => 'Rp0', 'Nominal baru' => 'Rp100.000'],
            ],
            'kas awal diubah' => [
                ['kas_awal_lama' => 0, 'kas_awal_baru' => 1000000],
                ['Kas awal lama' => 'Rp0', 'Kas awal baru' => 'Rp1.000.000'],
            ],
            'foto diganti' => [
                ['nota_path_lama' => 'nota/acak.jpg', 'poster_path_lama' => 'poster/acak.jpg'],
                ['Foto nota' => 'Diganti', 'Foto poster' => 'Diganti'],
            ],
            'kas ditutup' => [
                ['cash_closing_id' => 1, 'kas_seharusnya' => -5000, 'kas_dihitung' => 0, 'tanda_terima_seharusnya' => 1, 'tanda_terima_dihitung' => 0],
                ['Kas seharusnya' => '-Rp5.000', 'Tanda terima seharusnya' => 1, 'Kas dihitung' => 'Rp0', 'Tanda terima dihitung' => 0],
            ],
            'dibayar' => [
                ['payment_id' => 9, 'nominal' => 70000, 'metode' => 'tunai', 'dibayar_penyetuju' => true],
                ['Nominal' => 'Rp70.000', 'Metode' => 'Tunai'],
            ],
            'pencatatan bayar dibatalkan' => [
                ['pembayaran' => [
                    'id' => 9, 'submission_id' => 4, 'metode' => 'tunai', 'nominal' => 70000, 'nota_asli_diterima' => 1,
                    'dibayar_pada' => '2027-01-15 10:05:00', 'dibayar_oleh' => 2, 'pengambil_nama' => 'Budi', 'pengambil_nim' => '0123',
                    'is_pengganti' => 1, 'bukti_path' => 'bukti/acak.jpg', 'izin_path' => 'izin/acak.jpg', 'alasan_telat' => 'Sakit',
                ]],
                [
                    'Nominal' => 'Rp70.000', 'Metode' => 'Tunai', 'Dibayar pada' => '15/01/2027 10:05',
                    'Diambil oleh' => 'Budi (pengganti)', 'NIM pengambil' => '0123', 'Alasan telat' => 'Sakit',
                ],
            ],
        ];
    }
}
