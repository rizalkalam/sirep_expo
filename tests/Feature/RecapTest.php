<?php

namespace Tests\Feature;

use App\Actions\CloseCash;
use App\Actions\VoidPayment;
use App\Enums\PaymentMethod;
use App\Enums\SubmissionStatus;
use App\Enums\UserRole;
use App\Exceptions\ActionNotAllowed;
use App\Models\ActivityLog;
use App\Models\CashClosing;
use App\Models\Group;
use App\Models\Payment;
use App\Models\Semester;
use App\Models\Submission;
use App\Models\User;
use App\Support\RecapFile;
use App\Support\Rupiah;
use DateTimeInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use OpenSpout\Reader\XLSX\Reader;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use ZipArchive;

/** Dasbor, tutup kas, dan ekspor harus menunjukkan angka yang sama. */
class RecapTest extends TestCase
{
    use RefreshDatabase;

    private User $panitia;

    protected function setUp(): void
    {
        parent::setUp();
        Semester::factory()->create(['kas_awal' => 1000000]);
        $this->panitia = User::factory()->role(UserRole::Panitia)->create(['name' => 'Panitia Kas']);
    }

    public function test_angka_dasbor_tutup_kas_dan_ekspor_sama(): void
    {
        $this->seedClaims();
        $this->actingAs($this->panitia);

        // Dihitung dengan tangan dari seedClaims().
        $amounts = [
            'diajukan' => [2, 171000],
            'perlu_revisi' => [1, 40000],
            'ditolak' => [1, 50000],
            'disetujui' => [2, 135000],
            'sudah_diambil' => [2, 145000],
            'sudah_ditransfer' => [1, 65000],
        ];
        $cash = ['Kas awal' => 1000000, 'Total tunai' => 145000, 'Kas seharusnya' => 855000, 'Total transfer' => 65000, 'Disetujui, belum dibayar' => 135000, 'Jumlah tanda terima' => 2, 'Kelompok belum mengajukan' => 1];

        $dashboard = $this->get('/panitia')->assertOk();
        $this->assertSame($amounts, collect($dashboard->viewData('recap')->statuses)->map(fn (array $row): array => [$row['count'], $row['amount']])->all());
        foreach ([...array_column($amounts, 1), 855000] as $amount) {
            $dashboard->assertSee(Rupiah::format($amount));
        }
        $dashboard->assertSee(route('panitia.rekap.index'));

        $this->get('/panitia/rekap')->assertOk()->assertSee('Rp855.000')->assertSee('Rp1.000.000')->assertSee('Rp145.000');
        $this->post('/panitia/rekap', ['kas_dihitung' => '855000', 'tanda_terima_dihitung' => '2'])
            ->assertRedirect('/panitia/rekap')->assertSessionHas('success');
        $closing = CashClosing::sole();
        $this->assertSame([855000, 2], [$closing->kas_seharusnya, $closing->tanda_terima_seharusnya]);

        $sheets = $this->sheets();
        $recap = collect($sheets['Rekap']);
        foreach ($amounts as $status => [$count, $amount]) {
            $label = SubmissionStatus::from($status)->label();
            $this->assertSame([$label, $count, $amount], array_slice($recap->firstWhere(0, $label), 0, 3));
        }
        foreach ($cash as $label => $value) {
            $this->assertSame($value, $recap->firstWhere(0, $label)[1], $label);
        }

        // Baris demi baris juga dijumlahkan, supaya lembar Rekap tidak hanya cocok dengan dirinya sendiri.
        $claims = $this->records($sheets['Pengajuan']);
        $payments = $this->records($sheets['Pembayaran']);
        $this->assertCount(9, $claims);
        $this->assertSame(145000, $payments->where('Metode', 'Tunai')->sum('Nominal'));
        $this->assertSame(65000, $payments->where('Metode', 'Transfer')->sum('Nominal'));
        foreach ($amounts as $status => [$count, $amount]) {
            $rows = $claims->where('Status', SubmissionStatus::from($status)->label());
            $column = in_array($status, ['diajukan', 'perlu_revisi', 'ditolak'], true) ? 'Nominal nota' : 'Nominal disetujui';
            $this->assertSame([$count, $amount], [$rows->count(), $rows->sum($column)], $status);
        }
    }

    public function test_halaman_dan_ekspor_tetap_jalan_tanpa_data(): void
    {
        $this->actingAs($this->panitia);

        $this->get('/panitia')->assertOk()->assertSee('Rp1.000.000');
        $this->get('/panitia/rekap')->assertOk()->assertSee('Rp1.000.000');
        $this->assertCount(1, $this->sheets()['Pengajuan']);
    }

    public function test_tutup_kas_dihitung_kumulatif_sampai_hari_itu(): void
    {
        $this->travelTo('2027-01-15 23:59:00');
        $this->pay(75000);
        $first = $this->close(925000, 1);

        $this->travelTo('2027-01-16 09:00:00');
        $this->pay(60000);
        $second = $this->close(865000, 2);

        $this->assertSame(['2027-01-15', 925000, 1], [$first->tanggal->format('Y-m-d'), $first->fresh()->kas_seharusnya, $first->fresh()->tanda_terima_seharusnya]);
        $this->assertSame(['2027-01-16', 865000, 2], [$second->tanggal->format('Y-m-d'), $second->kas_seharusnya, $second->tanda_terima_seharusnya]);
        $this->actingAs($this->panitia)->get('/panitia/rekap')->assertSeeInOrder(['16/01/2027', '15/01/2027']);
    }

    /** Transfer tidak mengurangi kas dan tidak punya tanda terima. */
    public function test_transfer_tidak_mengurangi_kas(): void
    {
        Payment::factory()->transfer()->create();

        $closing = $this->close(1000000, 0);

        $this->assertSame([1000000, 0], [$closing->kas_seharusnya, $closing->tanda_terima_seharusnya]);
    }

    #[DataProvider('differences')]
    public function test_selisih_wajib_diberi_catatan(int $cash, int $receipts, string $message): void
    {
        $this->pay(75000);
        $this->actingAs($this->panitia);
        $data = ['kas_dihitung' => $cash, 'tanda_terima_dihitung' => $receipts];

        foreach ([[], ['catatan' => '   ']] as $note) {
            $this->from('/panitia/rekap')->post('/panitia/rekap', [...$data, ...$note])->assertRedirect('/panitia/rekap');
            $this->assertStringContainsString($message, session('error'));
            $this->assertDatabaseCount('cash_closings', 0);
        }
        $this->get('/panitia/rekap')->assertSee('value="'.$cash.'"', false);

        $this->post('/panitia/rekap', [...$data, 'catatan' => 'Salah kembalian'])->assertSessionHas('success');
        $this->assertSame('Salah kembalian', CashClosing::sole()->catatan);
        $this->get('/panitia/rekap')->assertSee($message)->assertSee('Salah kembalian');
    }

    /** @return array<string, array{int, int, string}> */
    public static function differences(): array
    {
        return [
            'kas kurang' => [920000, 1, 'Kas kurang Rp5.000'],
            'kas lebih' => [925001, 1, 'Kas lebih Rp1'],
            'tanda terima kurang' => [925000, 0, 'Tanda terima kurang 1'],
            'tanda terima lebih' => [925000, 3, 'Tanda terima lebih 2'],
        ];
    }

    public function test_angka_seharusnya_tidak_diterima_dari_formulir(): void
    {
        $this->actingAs($this->panitia);
        $this->post('/panitia/rekap', [
            'kas_dihitung' => '1000000', 'tanda_terima_dihitung' => '0',
            'kas_seharusnya' => '5', 'tanda_terima_seharusnya' => '9', 'tanggal' => '2020-01-01', 'ditutup_oleh' => '999',
        ])->assertSessionHas('success');

        $closing = CashClosing::sole();
        $this->assertSame([1000000, 0, $this->panitia->id], [$closing->kas_seharusnya, $closing->tanda_terima_seharusnya, $closing->ditutup_oleh]);
        $this->assertTrue($closing->tanggal->isToday());
    }

    public function test_isian_tutup_kas_diperiksa(): void
    {
        $this->actingAs($this->panitia);

        foreach (['', '-1', '1.5', 'abc', '1000000001'] as $value) {
            $this->post('/panitia/rekap', ['kas_dihitung' => $value, 'tanda_terima_dihitung' => $value])
                ->assertSessionHasErrors(['kas_dihitung', 'tanda_terima_dihitung']);
        }
        $this->assertDatabaseCount('cash_closings', 0);
    }

    public function test_hitung_ulang_di_hari_yang_sama_mengganti_dan_tetap_tercatat(): void
    {
        $this->close(990000, 0, 'Belum ketemu');
        $this->pay(75000);

        // Pembayaran masuk setelah kas ditutup, jadi panitia diingatkan menghitung ulang.
        $this->actingAs($this->panitia)->get('/panitia/rekap')->assertSee('Hitung ulang kas hari ini');

        $this->close(925000, 1);

        $closing = CashClosing::sole();
        $this->assertSame([925000, 925000, null], [$closing->kas_seharusnya, $closing->kas_dihitung, $closing->catatan]);

        $logs = ActivityLog::query()->where('aksi', 'close_cash')->orderBy('id')->get();
        $this->assertSame([990000, 925000], $logs->map(fn (ActivityLog $log): int => $log->data['kas_dihitung'])->all());
        $this->assertSame('Belum ketemu', $logs->first()->alasan);
        $this->get('/panitia/rekap')->assertDontSee('Hitung ulang kas hari ini')->assertSee('Hitungan sebelumnya')->assertSee('Rp990.000')->assertSee('Belum ketemu');
    }

    /** Pembayaran yang dibatalkan kembali menambah kas seharusnya, tetapi hari yang sudah lewat tidak berubah. */
    public function test_pembatalan_bayar_tidak_mengubah_tutup_kas_yang_lalu(): void
    {
        $this->travelTo('2027-01-15 10:00:00');
        $payment = $this->pay(75000);
        $first = $this->close(925000, 1);

        $this->travelTo('2027-01-16 10:00:00');
        app(VoidPayment::class)->handle($payment->submission, User::factory()->create(), 'Salah catat');
        $second = $this->close(1000000, 0);

        $this->assertSame(925000, $first->fresh()->kas_seharusnya);
        $this->assertSame(1000000, $second->kas_seharusnya);
    }

    public function test_kas_seharusnya_minus_diberi_peringatan(): void
    {
        Semester::current()->update(['kas_awal' => 0]);
        $this->pay(75000);

        $this->actingAs($this->panitia);
        $this->get('/panitia')->assertSee('-Rp75.000');
        $this->get('/panitia/rekap')->assertSee('-Rp75.000')->assertSee('Periksa kas awal di Pengaturan');
        $this->assertSame(-75000, $this->close(0, 1, 'Kas awal belum diisi')->kas_seharusnya);
    }

    public function test_rekap_hanya_untuk_akun_panitia_yang_aktif(): void
    {
        $this->get('/panitia/rekap')->assertRedirect('/panitia/login');
        $this->post('/panitia/rekap')->assertRedirect('/panitia/login');
        $this->get('/panitia/rekap/ekspor')->assertRedirect('/panitia/login');

        foreach (UserRole::cases() as $role) {
            $this->actingAs(User::factory()->role($role)->create());
            $this->get('/panitia/rekap')->assertOk();
            $this->get('/panitia/rekap/ekspor')->assertOk();
        }

        $this->actingAs(User::factory()->inactive()->create())->get('/panitia/rekap/ekspor')->assertRedirect('/panitia/login');

        $this->expectException(AuthorizationException::class);
        app(CloseCash::class)->handle(User::factory()->inactive()->create(), 1000000, 0);
    }

    public function test_aksi_menolak_hitungan_minus(): void
    {
        $this->expectException(ActionNotAllowed::class);
        app(CloseCash::class)->handle($this->panitia, -1, 0, 'Catatan');
    }

    public function test_ekspor_menjaga_nol_di_depan_dan_tidak_membuat_rumus(): void
    {
        $formula = '=HYPERLINK("http://contoh.test","klik")';
        $group = Group::factory()->create(['nama' => '=1+1', 'perwakilan_nim' => '0012345678']);
        $submission = Submission::factory()->sudahDiambil()->create([
            'group_id' => $group, 'judul_poster' => $formula, 'percetakan' => '+62', 'nomor_nota' => '-001', 'whatsapp' => '081200001111',
            'bank' => '@BCA', 'no_rekening' => '0009876543210987', 'pemilik_rekening' => 'Budi & <Ani>', 'tanggal_cetak' => '2027-01-10',
        ]);
        Payment::factory()->create(['submission_id' => $submission, 'pengambil_nama' => $formula, 'pengambil_nim' => '0098', 'dibayar_pada' => '2027-01-15 10:05:00', 'alasan_telat' => '=2+2']);

        $response = $this->actingAs($this->panitia)->get('/panitia/rekap/ekspor');
        $response->assertDownload('rekap-reimburse-'.today()->format('Y-m-d').'.xlsx');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringNotContainsString('public', $response->headers->get('Cache-Control'));

        $sheets = $this->sheets();
        $claim = $this->records($sheets['Pengajuan'])->sole();
        $this->assertSame(
            ['=1+1', '0012345678', '081200001111', '0009876543210987', $formula, '+62', '-001', '@BCA', 'Budi & <Ani>'],
            [$claim['Kelompok'], $claim['NIM'], $claim['WhatsApp'], $claim['Nomor rekening'], $claim['Judul poster'], $claim['Percetakan'], $claim['Nomor nota'], $claim['Bank'], $claim['Pemilik rekening']],
        );
        $this->assertSame('10/01/2027', $claim['Tanggal cetak']->format('d/m/Y'));

        $payment = $this->records($sheets['Pembayaran'])->sole();
        $this->assertSame([$formula, '0098', '=2+2', 75000], [$payment['Pengambil'], $payment['NIM pengambil'], $payment['Alasan telat'], $payment['Nominal']]);
        $this->assertInstanceOf(DateTimeInterface::class, $payment['Dibayar pada']);
        $this->assertSame('15/01/2027 10:05', $payment['Dibayar pada']->format('d/m/Y H:i'));

        $path = RecapFile::create();
        $zip = new ZipArchive;
        $zip->open($path);
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $content = $zip->getFromIndex($i);
            $this->assertStringNotContainsString('<f>', $content);
            // Tautan rahasia kelompok tidak ikut diekspor.
            $this->assertStringNotContainsString($group->token, $content);
        }
        $zip->close();
        unlink($path);
    }

    private function seedClaims(): void
    {
        Submission::factory()->create(['nominal_nota' => 85000]);
        Submission::factory()->create(['nominal_nota' => 86000]);
        Submission::factory()->perluRevisi()->create(['nominal_nota' => 40000]);
        Submission::factory()->ditolak()->create(['nominal_nota' => 50000]);
        Submission::factory()->disetujui(75000)->create();
        Submission::factory()->disetujui(60000)->create();
        $this->pay(75000);
        $this->pay(70000);
        Payment::factory()->transfer()->create(['submission_id' => Submission::factory()->sudahDitransfer(65000)]);
        Group::factory()->create();
    }

    private function pay(int $amount): Payment
    {
        return Payment::factory()->create(['submission_id' => Submission::factory()->sudahDiambil($amount), 'metode' => PaymentMethod::Tunai]);
    }

    private function close(int $cash, int $receipts, ?string $note = null): CashClosing
    {
        return app(CloseCash::class)->handle($this->panitia, $cash, $receipts, $note);
    }

    /** @return array<string, list<list<mixed>>> */
    private function sheets(): array
    {
        $path = RecapFile::create();
        $reader = new Reader;
        $reader->open($path);
        $sheets = [];

        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $sheets[$sheet->getName()][] = $row->toArray();
            }
        }

        $reader->close();
        unlink($path);

        return $sheets;
    }

    /**
     * Baris pertama menjadi nama kolom.
     *
     * @param  list<list<mixed>>  $rows
     * @return Collection<int, array<string, mixed>>
     */
    private function records(array $rows): Collection
    {
        $header = array_shift($rows);

        return collect($rows)->map(fn (array $row): array => array_combine($header, array_pad($row, count($header), '')));
    }
}
