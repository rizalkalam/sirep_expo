<?php

namespace Tests\Feature\Actions;

use App\Actions\RecordPayment;
use App\Actions\ReleasePayment;
use App\Actions\StartPayment;
use App\Actions\VoidPayment;
use App\Enums\PaymentMethod;
use App\Enums\PaymentMethodOption;
use App\Enums\SubmissionStatus;
use App\Enums\UserRole;
use App\Exceptions\ActionNotAllowed;
use App\Models\Group;
use App\Models\Payment;
use App\Models\Semester;
use App\Models\Submission;
use App\Models\User;
use App\Support\PaymentDetails;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $panitia;

    private User $admin;

    private Submission $submission;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::disk('local')->put('bukti/a.jpg', 'x');
        Storage::disk('local')->put('izin/a.jpg', 'x');
        Semester::factory()->create();
        $this->panitia = User::factory()->role(UserRole::Panitia)->create(['name' => 'Sari']);
        $this->admin = User::factory()->role(UserRole::Admin)->create();
        $this->submission = Submission::factory()->denganRekening()->disetujui(70000)
            ->for(Group::factory()->state(['perwakilan_nama' => 'Budi', 'perwakilan_nim' => '0123']))
            ->create();
    }

    public function test_pembayaran_tunai_memakai_nominal_dari_server(): void
    {
        $this->start();
        $payment = $this->pay($this->cash());

        $this->assertSame(70000, $payment->nominal);
        $this->assertSame($this->panitia->id, $payment->dibayar_oleh);
        $submission = $this->submission->fresh();
        $this->assertSame(SubmissionStatus::SudahDiambil, $submission->status);
        $this->assertNull($submission->processing_by);
        $this->assertNull($submission->processing_at);
    }

    public function test_konfirmasi_kedua_gagal_dan_hanya_ada_satu_pembayaran(): void
    {
        $this->start();
        $this->pay($this->cash());

        $this->assertRejected(fn () => $this->pay($this->cash()));
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_pelanggaran_unique_index_menjadi_pesan_yang_jelas(): void
    {
        $this->start();
        Payment::factory()->create(['submission_id' => $this->submission->id]);

        $this->assertRejected(fn () => $this->pay($this->cash()), 'sudah');
        $this->assertDatabaseCount('payments', 1);
        $this->assertSame(SubmissionStatus::Disetujui, $this->submission->fresh()->status);
    }

    public function test_konfirmasi_tanpa_proses_bayar_ditolak(): void
    {
        $this->assertRejected(fn () => $this->pay($this->cash()));
        $this->start($this->admin);
        $this->assertRejected(fn () => $this->pay($this->cash()));
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_panitia_lain_ditolak_sampai_15_menit(): void
    {
        $this->freezeSecond();
        $this->start();
        $lain = User::factory()->role(UserRole::Panitia)->create();

        $this->travel(14)->minutes();
        $this->assertRejected(fn () => $this->start($lain), 'Sari');

        $this->travel(1)->minutes();
        $this->start($lain);
        $this->assertSame($lain->id, $this->submission->fresh()->processing_by);
        $this->assertRejected(fn () => $this->pay($this->cash()));
    }

    public function test_batal_melepas_proses_dan_hanya_oleh_pemrosesnya(): void
    {
        $this->start();
        $this->assertRejected(fn () => app(ReleasePayment::class)->handle($this->submission, $this->admin));

        app(ReleasePayment::class)->handle($this->submission, $this->panitia);
        $this->start($this->admin);
        $this->assertSame($this->admin->id, $this->submission->fresh()->processing_by);
    }

    public function test_syarat_tunai(): void
    {
        $this->start();

        $this->assertRejected(fn () => $this->pay(new PaymentDetails(PaymentMethod::Tunai, 'bukti/a.jpg', true, '', '0123')));
        $this->assertRejected(fn () => $this->pay(new PaymentDetails(PaymentMethod::Tunai, 'bukti/a.jpg', true, 'Budi', '')));
        $this->assertRejected(fn () => $this->pay(new PaymentDetails(PaymentMethod::Tunai, '', true, 'Budi', '0123')));
        $this->assertRejected(fn () => $this->pay(new PaymentDetails(PaymentMethod::Tunai, 'bukti/hilang.jpg', true, 'Budi', '0123')));
        $this->assertRejected(fn () => $this->pay(new PaymentDetails(PaymentMethod::Tunai, 'bukti/a.jpg', true, 'Budi', '0123', isPengganti: true)));

        $payment = $this->pay(new PaymentDetails(PaymentMethod::Tunai, 'bukti/a.jpg', true, 'Budi', '0123', isPengganti: true, izinPath: 'izin/a.jpg'));
        $this->assertTrue($payment->fresh()->is_pengganti);
        $this->assertSame('0123', $payment->fresh()->pengambil_nim);
    }

    public function test_syarat_transfer(): void
    {
        $this->start();
        $this->assertRejected(fn () => $this->pay(new PaymentDetails(PaymentMethod::Transfer, '', true)));

        $payment = $this->pay(new PaymentDetails(PaymentMethod::Transfer, 'bukti/a.jpg', true, 'Diabaikan', '1'));
        $this->assertNull($payment->pengambil_nama);
        $this->assertSame(SubmissionStatus::SudahDitransfer, $this->submission->fresh()->status);
    }

    public function test_transfer_tanpa_nomor_rekening_ditolak(): void
    {
        $this->submission->update(['no_rekening' => null]);
        $this->start();

        $this->assertRejected(fn () => $this->pay(new PaymentDetails(PaymentMethod::Transfer, 'bukti/a.jpg', true)));
    }

    public function test_metode_harus_sesuai_pengaturan(): void
    {
        $this->start();

        Semester::current()->update(['metode_bayar' => PaymentMethodOption::Transfer]);
        $this->assertRejected(fn () => $this->pay($this->cash()));

        Semester::current()->update(['metode_bayar' => PaymentMethodOption::Tunai]);
        $this->assertRejected(fn () => $this->pay(new PaymentDetails(PaymentMethod::Transfer, 'bukti/a.jpg', true)));
    }

    public function test_lewat_batas_pengambilan_hanya_admin_dengan_alasan(): void
    {
        $this->start();
        Semester::current()->update(['batas_pengambilan' => '2027-01-15']);
        $this->travelTo('2027-01-16 00:00:00');

        $this->assertRejected(fn () => $this->pay($this->cash('Telat')));
        $this->assertRejected(fn () => $this->start($this->panitia));

        $this->start($this->admin);
        $this->assertRejected(fn () => $this->pay($this->cash(), $this->admin));
        $this->assertSame('Telat', $this->pay($this->cash('Telat'), $this->admin)->alasan_telat);
    }

    public function test_panitia_penyetuju_tidak_bisa_membayar(): void
    {
        $this->submission->forceFill(['approved_by' => $this->panitia->id])->save();
        $this->assertRejected(fn () => $this->start($this->panitia), 'menyetujui');

        $this->submission->forceFill(['processing_by' => $this->panitia->id, 'processing_at' => now()])->save();
        $this->assertRejected(fn () => $this->pay($this->cash(), $this->panitia), 'menyetujui');

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_admin_penyetuju_boleh_membayar_dan_tercatat_di_riwayat(): void
    {
        $this->submission->forceFill(['approved_by' => $this->admin->id])->save();
        $this->start($this->admin);
        $this->pay($this->cash(), $this->admin);

        $log = $this->submission->activityLogs()->latest('id')->first();
        $this->assertSame($this->admin->id, $log->user_id);
        $this->assertTrue($log->data['dibayar_penyetuju']);
    }

    public function test_pembayaran_oleh_orang_lain_tidak_ditandai_sebagai_penyetuju(): void
    {
        $this->start();
        $this->pay($this->cash());

        $this->assertArrayNotHasKey('dibayar_penyetuju', $this->submission->activityLogs()->latest('id')->first()->data);
    }

    public function test_nota_asli_wajib_untuk_tunai_dan_transfer(): void
    {
        $this->start();

        foreach (PaymentMethod::cases() as $method) {
            $this->assertRejected(fn () => $this->pay(new PaymentDetails($method, 'bukti/a.jpg', false, 'Budi', '0123')), 'Nota asli');
        }

        $this->assertTrue($this->pay($this->cash())->fresh()->nota_asli_diterima);
    }

    public function test_pengambil_harus_perwakilan_terdaftar_atau_pengganti_dengan_izin(): void
    {
        $this->start();
        $this->assertRejected(fn () => $this->pay(new PaymentDetails(PaymentMethod::Tunai, 'bukti/a.jpg', true, 'Budi', '9999')), 'NIM');

        $payment = $this->pay(new PaymentDetails(PaymentMethod::Tunai, 'bukti/a.jpg', true, 'Citra', '9999', isPengganti: true, izinPath: 'izin/a.jpg'));
        $this->assertSame('9999', $payment->pengambil_nim);
    }

    public function test_pembatalan_menyimpan_salinan_dan_bisa_dibayar_ulang(): void
    {
        $this->start();
        $payment = $this->pay($this->cash());

        app(VoidPayment::class)->handle($this->submission, $this->admin, 'Salah kelompok');

        $log = $this->submission->activityLogs()->latest('id')->first();
        $this->assertSame('Salah kelompok', $log->alasan);
        $this->assertEquals($payment->fresh()?->getAttributes() ?? [], []);
        foreach (['id' => $payment->id, 'nominal' => 70000, 'metode' => 'tunai', 'pengambil_nama' => 'Budi',
            'pengambil_nim' => '0123', 'bukti_path' => 'bukti/a.jpg', 'dibayar_oleh' => $this->panitia->id] as $key => $value) {
            $this->assertSame($value, $log->data['pembayaran'][$key]);
        }
        $this->assertDatabaseCount('payments', 0);
        Storage::disk('local')->assertExists('bukti/a.jpg');
        $this->assertSame(70000, $this->submission->fresh()->nominal_disetujui);

        $this->start();
        $this->pay($this->cash());
        $this->assertDatabaseCount('payments', 1);
    }

    private function start(?User $user = null): void
    {
        app(StartPayment::class)->handle($this->submission, $user ?? $this->panitia);
    }

    private function cash(?string $alasanTelat = null): PaymentDetails
    {
        return new PaymentDetails(PaymentMethod::Tunai, 'bukti/a.jpg', true, 'Budi', '0123', alasanTelat: $alasanTelat);
    }

    private function pay(PaymentDetails $details, ?User $user = null): Payment
    {
        return app(RecordPayment::class)->handle($this->submission, $user ?? $this->panitia, $details);
    }

    private function assertRejected(callable $callback, string $contains = ''): void
    {
        try {
            $callback();
        } catch (ActionNotAllowed $e) {
            $this->assertStringContainsString($contains, $e->getMessage());

            return;
        }
        $this->fail('Seharusnya ditolak.');
    }
}
