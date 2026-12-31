<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\SubmissionStatus;
use App\Enums\UserRole;
use App\Models\Payment;
use App\Models\Semester;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Halaman proses bayar dan tanda terima di panel. Aturan aksinya diuji di tests/Feature/Actions. */
class PaymentPageTest extends TestCase
{
    use RefreshDatabase;

    private User $payer;

    private Submission $submission;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Semester::factory()->create();
        $this->payer = User::factory()->role(UserRole::Panitia)->create(['name' => 'Fajar Nugroho']);
        $this->submission = Submission::factory()->disetujui(70000)->create();
    }

    public function test_mulai_lalu_catat_pembayaran_tunai(): void
    {
        $this->actingAs($this->payer)->get($this->url('bayar'))->assertOk()
            ->assertSee('BOLEH DIBAYAR')->assertSee('Rp70.000')->assertDontSee('name="bukti"', false);

        $this->post($this->url('bayar/mulai'))->assertRedirect($this->url('bayar'));
        $this->get($this->url('bayar'))->assertOk()
            ->assertSee('Anda sedang memproses pengajuan ini')
            ->assertSee('Tujuh puluh ribu rupiah')
            ->assertSee('name="bukti"', false);

        $this->post($this->url('bayar'), $this->cash(['nominal' => 999999]))
            ->assertRedirect($this->url('bayar'))->assertSessionHas('success');

        $payment = Payment::sole();
        $this->assertSame(70000, $payment->nominal);
        $this->assertSame($this->payer->id, $payment->dibayar_oleh);
        $this->assertSame(SubmissionStatus::SudahDiambil, $this->submission->fresh()->status);
        Storage::disk('local')->assertExists($payment->bukti_path);

        $this->get($this->url('bayar'))->assertOk()->assertSee('SUDAH DIBAYAR')->assertDontSee('name="bukti"', false);
        $this->get($this->url('berkas/bukti'))->assertOk();
        $this->get($this->url('berkas/izin'))->assertNotFound();
    }

    public function test_pembayaran_transfer_dengan_peringatan_nama_rekening(): void
    {
        $this->submission->update(['bank' => 'BCA', 'no_rekening' => '0012345678', 'pemilik_rekening' => 'Orang Lain']);
        $this->actingAs($this->payer)->post($this->url('bayar/mulai'));

        $this->get($this->url('bayar'))->assertOk()
            ->assertSee('0012345678')->assertSee('Nama pemilik rekening berbeda');

        $this->post($this->url('bayar'), [
            'metode' => 'transfer',
            'nota_asli' => '1',
            'bukti' => UploadedFile::fake()->image('transfer.jpg'),
        ])->assertSessionHas('success');

        $this->assertSame(PaymentMethod::Transfer, Payment::sole()->metode);
        $this->assertSame(SubmissionStatus::SudahDitransfer, $this->submission->fresh()->status);
    }

    public function test_daftar_periksa_wajib_dicentang(): void
    {
        $this->actingAs($this->payer)->post($this->url('bayar/mulai'));

        $this->from($this->url('bayar'))->post($this->url('bayar'), $this->cash(['nota_asli' => null, 'ktm' => null, 'hitung' => null, 'tanda_tangan' => null]))
            ->assertSessionHasErrors(['nota_asli', 'ktm', 'hitung', 'tanda_tangan']);

        $this->assertSame(0, Payment::count());
    }

    public function test_isian_yang_ditolak_dijelaskan_di_atas_halaman(): void
    {
        $this->actingAs($this->payer)->post($this->url('bayar/mulai'));

        $this->from($this->url('bayar'))->followingRedirects()
            ->post($this->url('bayar'), $this->cash(['bukti' => UploadedFile::fake()->create('foto.heic', 10, 'image/heic')]))
            ->assertSee('Pembayaran belum dicatat')
            ->assertSee('Pilih foto lagi');
    }

    public function test_pengganti_wajib_mengunggah_izin(): void
    {
        $this->actingAs($this->payer)->post($this->url('bayar/mulai'));
        $data = $this->cash(['is_pengganti' => '1', 'pengambil_nim' => '999']);

        $this->post($this->url('bayar'), $data)->assertSessionHasErrors('izin');
        $this->post($this->url('bayar'), [...$data, 'izin' => UploadedFile::fake()->image('izin.jpg')])->assertSessionHas('success');

        Storage::disk('local')->assertExists(Payment::sole()->izin_path);
        $this->get($this->url('berkas/izin'))->assertOk();
    }

    public function test_penolakan_aksi_tidak_meninggalkan_file(): void
    {
        $this->actingAs($this->payer)->post($this->url('bayar/mulai'));

        $this->post($this->url('bayar'), $this->cash(['pengambil_nim' => '999']))->assertSessionHas('error');

        $this->assertSame(0, Payment::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_panitia_lain_tidak_bisa_membayar_yang_sedang_diproses(): void
    {
        $this->actingAs($this->payer)->post($this->url('bayar/mulai'));
        $other = User::factory()->role(UserRole::Panitia)->create();

        $this->actingAs($other)->get($this->url('bayar'))
            ->assertSee('SEDANG DIPROSES')->assertSee('Fajar Nugroho')->assertDontSee('name="bukti"', false);
        $this->post($this->url('bayar/mulai'))->assertSessionHas('error');
        $this->post($this->url('bayar'), $this->cash())->assertSessionHas('error');
        $this->post($this->url('bayar/batal'))->assertSessionHas('error');

        $this->assertSame(0, Payment::count());
        $this->assertSame($this->payer->id, $this->submission->fresh()->processing_by);

        $this->actingAs($this->payer)->post($this->url('bayar/batal'))->assertSessionHas('success');
        $this->assertNull($this->submission->fresh()->processing_by);
    }

    public function test_admin_penyetuju_melihat_peringatan_dan_tercatat(): void
    {
        $admin = $this->submission->approver;

        $this->actingAs($admin)->get($this->url('bayar'))->assertOk()
            ->assertSee('bayar/mulai', false)->assertSee('Anda juga yang menyetujui');
        $this->post($this->url('bayar/mulai'));
        $this->post($this->url('bayar'), $this->cash())->assertSessionHas('success');

        $this->get($this->url('bayar'))->assertSee('Disetujui dan dibayar oleh orang yang sama');
        $this->get("/panitia/pengajuan/{$this->submission->id}")->assertSee('Disetujui dan dibayar oleh orang yang sama');
    }

    public function test_panitia_penyetuju_tidak_bisa_membayar(): void
    {
        $this->submission->approver->update(['role' => UserRole::Panitia]);

        $this->actingAs($this->submission->approver->fresh())->get($this->url('bayar'))->assertOk()
            ->assertSee('dilakukan panitia lain')->assertDontSee('bayar/mulai', false);
        $this->post($this->url('bayar/mulai'))->assertSessionHas('error');

        $this->assertNull($this->submission->fresh()->processing_by);
    }

    public function test_lewat_batas_hanya_admin_dengan_alasan(): void
    {
        Semester::current()->update(['batas_pengambilan' => today()->subDay()]);

        $this->actingAs($this->payer)->get($this->url('bayar'))->assertSee('Hanya admin')->assertDontSee('bayar/mulai', false);

        $this->actingAs(User::factory()->create())->post($this->url('bayar/mulai'));
        $this->get($this->url('bayar'))->assertSee('name="alasan_telat"', false);
        $this->post($this->url('bayar'), $this->cash())->assertSessionHas('error');
        $this->post($this->url('bayar'), $this->cash(['alasan_telat' => 'Sakit']))->assertSessionHas('success');
    }

    public function test_tanda_terima_dua_rangkap_hanya_untuk_yang_disetujui(): void
    {
        $response = $this->actingAs($this->payer)->get($this->url('tanda-terima'))->assertOk()
            ->assertSee($this->submission->no_bukti)
            ->assertSee('Rp70.000')
            ->assertSee('Tujuh puluh ribu rupiah')
            ->assertSee($this->submission->perwakilan_nim);
        $this->assertSame(2, substr_count($response->getContent(), 'TANDA TERIMA REIMBURSE POSTER A1'));

        $this->get($this->url('tanda-terima?pengganti=1'))->assertOk()->assertDontSee($this->submission->perwakilan_nim);

        $this->submission->forceFill(['status' => SubmissionStatus::Diajukan])->save();
        $this->get($this->url('tanda-terima'))->assertNotFound();
    }

    public function test_hanya_admin_yang_bisa_membatalkan_pencatatan(): void
    {
        $this->actingAs($this->payer)->post($this->url('bayar/mulai'));
        $this->post($this->url('bayar'), $this->cash());
        $proof = Payment::sole()->bukti_path;

        $this->post($this->url('batalkan-pembayaran'), ['alasan' => 'Salah kelompok'])->assertForbidden();

        $this->actingAs(User::factory()->create());
        $this->post($this->url('batalkan-pembayaran'), ['alasan' => ''])->assertSessionHasErrors('alasan');
        $this->post($this->url('batalkan-pembayaran'), ['alasan' => 'Salah kelompok'])->assertSessionHas('success');

        $this->assertSame(0, Payment::count());
        $this->assertSame(SubmissionStatus::Disetujui, $this->submission->fresh()->status);
        Storage::disk('local')->assertExists($proof);
    }

    public function test_tamu_tidak_bisa_membuka_halaman_bayar(): void
    {
        foreach (['bayar', 'tanda-terima', 'berkas/bukti'] as $path) {
            $this->get($this->url($path))->assertRedirect(route('panitia.login'));
        }
    }

    private function url(string $path): string
    {
        return "/panitia/pengajuan/{$this->submission->id}/{$path}";
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function cash(array $override = []): array
    {
        return [
            'metode' => 'tunai',
            'ktm' => '1',
            'nota_asli' => '1',
            'hitung' => '1',
            'tanda_tangan' => '1',
            'pengambil_nama' => $this->submission->perwakilan_nama,
            'pengambil_nim' => $this->submission->perwakilan_nim,
            'bukti' => UploadedFile::fake()->image('tanda-terima.jpg'),
            ...$override,
        ];
    }
}
