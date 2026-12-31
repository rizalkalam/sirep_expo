<?php

namespace Tests\Feature;

use App\Enums\PaymentMethodOption;
use App\Enums\SubmissionStatus;
use App\Models\Group;
use App\Models\Payment;
use App\Models\Semester;
use App\Models\Submission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GroupPageTest extends TestCase
{
    use RefreshDatabase;

    private Group $group;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Semester::factory()->create();
        $this->group = Group::factory()->create(['perwakilan_nama' => 'Ani Lestari', 'perwakilan_nim' => '0077123']);
    }

    public function test_beranda_menampilkan_nilai_dari_pengaturan(): void
    {
        Semester::current()->update([
            'plafon' => 65000,
            'batas_pengajuan' => '2027-01-15',
            'tempat_pengambilan' => 'Ruang BEM lantai 2',
            'kontak' => '0812-1111-2222',
        ]);

        $this->get('/')->assertOk()
            ->assertSee('Rp65.000')
            ->assertSee('15/01/2027')
            ->assertSee('Ruang BEM lantai 2')
            ->assertSee('0812-1111-2222');
    }

    public function test_halaman_kelompok_menampilkan_formulir_dengan_header_privasi(): void
    {
        $this->get($this->url())->assertOk()
            ->assertSee($this->group->nama)
            ->assertSee('Ani Lestari')
            ->assertSee('0077123')
            ->assertSee('name="nota"', false)
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_tombol_chat_memakai_nomor_kontak_tanpa_membocorkan_tautan(): void
    {
        Semester::current()->update(['kontak' => '0812-1111-2222']);

        $this->get('/')->assertSee('https://wa.me/6281211112222?text=', false);

        $html = $this->get($this->url())->assertSee('https://wa.me/6281211112222?text=', false)->getContent();
        preg_match('#https://wa\.me/[^"]+#', $html, $link);
        $this->assertStringContainsString($this->group->nama, urldecode($link[0]));
        $this->assertStringNotContainsString($this->group->token, $link[0]);
    }

    public function test_token_salah_menghasilkan_404(): void
    {
        $this->get('/k/salah')->assertNotFound();
        $this->post('/k/salah', $this->form())->assertNotFound();
        $this->put('/k/salah', $this->form())->assertNotFound();
        $this->get('/k/salah/berkas/nota')->assertNotFound();
    }

    public function test_pengajuan_tersimpan_dengan_file_privat(): void
    {
        $this->post($this->url(), $this->form())
            ->assertRedirect($this->url())
            ->assertSessionHas('success');

        $submission = Submission::sole();
        $this->assertSame(SubmissionStatus::Diajukan, $submission->status);
        $this->assertSame(85000, $submission->nominal_nota);
        $this->assertSame('081234567890', $submission->whatsapp);
        $this->assertSame('Ani Lestari', $submission->perwakilan_nama);
        $this->assertNull($submission->no_rekening);
        Storage::disk('local')->assertExists([$submission->nota_path, $submission->poster_path]);

        $this->get($this->url())->assertOk()
            ->assertSee('RB-001')
            ->assertSee('Diajukan')
            ->assertDontSee('name="nota"', false);
    }

    public function test_kirim_dua_kali_tetap_satu_pengajuan_tanpa_file_sisa(): void
    {
        $this->post($this->url(), $this->form());
        $this->post($this->url(), $this->form())
            ->assertRedirect($this->url())
            ->assertSessionHas('error', 'Kelompok ini sudah mengirim pengajuan.');

        $this->assertDatabaseCount('submissions', 1);
        $this->assertCount(2, Storage::disk('local')->allFiles());
    }

    public function test_batas_pengajuan_menutup_formulir(): void
    {
        Semester::current()->update(['batas_pengajuan' => today()->subDay()]);

        $this->get($this->url())->assertSee('Pengajuan sudah ditutup')->assertDontSee('name="nota"', false);
        $this->post($this->url(), $this->form())->assertSessionHas('error');

        $this->assertDatabaseCount('submissions', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_kelompok_tanpa_perwakilan_belum_bisa_mengajukan(): void
    {
        $this->group->update(['perwakilan_nim' => null]);

        $this->get($this->url())->assertSee('Perwakilan belum didaftarkan')->assertDontSee('name="nota"', false);
    }

    /** @return array<string, array{string, mixed}> */
    public static function isianSalah(): array
    {
        return [
            'nota kosong' => ['nota', null],
            'nota bukan gambar atau pdf' => ['nota', UploadedFile::fake()->create('nota.exe', 10, 'application/x-msdownload')],
            'nota lebih dari 10 MB' => ['nota', UploadedFile::fake()->create('nota.jpg', 10241, 'image/jpeg')],
            'poster kosong' => ['poster', null],
            'nominal nol' => ['nominal_nota', '0'],
            'nominal desimal' => ['nominal_nota', '85000,00'],
            'nominal koma ribuan' => ['nominal_nota', '85,000'],
            'whatsapp bukan nomor' => ['whatsapp', 'abc'],
            'tanggal cetak besok' => ['tanggal_cetak', '2999-01-01'],
            'aturan belum disetujui' => ['setuju_aturan', null],
        ];
    }

    #[DataProvider('isianSalah')]
    public function test_isian_salah_kembali_ke_formulir(string $field, mixed $value): void
    {
        // Alamat sebelumnya sengaja dibuat lain: gambar yang dimuat bisa menimpanya di sesi.
        $this->from('/')->post($this->url(), [$field => $value] + $this->form())
            ->assertRedirect($this->url())
            ->assertSessionHasErrors($field);

        $this->assertDatabaseCount('submissions', 0);
    }

    public function test_nominal_dengan_titik_ribuan_diterima(): void
    {
        $this->post($this->url(), ['nominal_nota' => 'Rp 1.085.000'] + $this->form())->assertSessionHasNoErrors();

        $this->assertSame(1085000, Submission::sole()->nominal_nota);
    }

    public function test_rekening_wajib_jika_memilih_transfer(): void
    {
        $this->post($this->url(), ['metode' => 'transfer'] + $this->form())
            ->assertSessionHasErrors(['bank', 'no_rekening', 'pemilik_rekening']);

        $this->post($this->url(), ['metode' => 'transfer'] + $this->rekening() + $this->form())->assertSessionHasNoErrors();

        $this->assertSame('0012345678', Submission::sole()->no_rekening);
    }

    public function test_rekening_diabaikan_jika_memilih_atau_hanya_tunai(): void
    {
        $this->post($this->url(), $this->rekening() + $this->form())->assertSessionHasNoErrors();
        $this->assertNull(Submission::sole()->no_rekening);

        $this->group = Group::factory()->create();
        Semester::current()->update(['metode_bayar' => PaymentMethodOption::Tunai]);

        $this->get($this->url())->assertDontSee('name="no_rekening"', false);
        $this->post($this->url(), ['metode' => 'transfer'] + $this->rekening() + $this->form())->assertSessionHasNoErrors();
        $this->assertNull($this->group->submission->no_rekening);
    }

    public function test_metode_hanya_transfer_mewajibkan_rekening(): void
    {
        Semester::current()->update(['metode_bayar' => PaymentMethodOption::Transfer]);

        $this->post($this->url(), $this->form())->assertSessionHasErrors(['bank', 'no_rekening', 'pemilik_rekening']);
    }

    public function test_revisi_membuka_formulir_dengan_data_lama_dan_foto_lama_dipertahankan(): void
    {
        $this->post($this->url(), $this->form());
        $old = Submission::sole();
        $old->forceFill(['status' => SubmissionStatus::PerluRevisi, 'catatan' => 'Foto nota buram.'])->save();
        Semester::current()->update(['batas_pengajuan' => today()->subDay()]);

        $this->get($this->url())
            ->assertSee('Foto nota buram.')
            ->assertSee('value="Cetak Jaya"', false)
            ->assertSee('value="85000"', false);

        $this->put($this->url(), ['judul_poster' => 'Judul baru', 'nota' => null, 'poster' => null] + $this->form())
            ->assertRedirect($this->url())
            ->assertSessionHas('success');

        $new = $old->fresh();
        $this->assertSame(SubmissionStatus::Diajukan, $new->status);
        $this->assertSame('Judul baru', $new->judul_poster);
        $this->assertSame($old->nota_path, $new->nota_path);
        $this->assertSame($old->poster_path, $new->poster_path);
    }

    public function test_pengajuan_yang_sedang_diperiksa_tidak_bisa_diubah(): void
    {
        $this->post($this->url(), $this->form());

        $this->put($this->url(), ['judul_poster' => 'Diam-diam'] + $this->form())->assertSessionHas('error');

        $this->assertNotSame('Diam-diam', Submission::sole()->judul_poster);
        $this->assertCount(2, Storage::disk('local')->allFiles());
    }

    public function test_kirim_ulang_tanpa_pengajuan_menghasilkan_404(): void
    {
        $this->put($this->url(), $this->form())->assertNotFound();
    }

    public function test_disetujui_menampilkan_nominal_dan_jadwal(): void
    {
        Submission::factory()->for($this->group)->disetujui(70000)->create();

        $this->get($this->url())
            ->assertSee('Rp70.000')
            ->assertSee('Sekretariat panitia')
            ->assertSee('Senin sampai Jumat')
            ->assertSee('KTM');
    }

    public function test_ditolak_menampilkan_alasan(): void
    {
        Submission::factory()->for($this->group)->ditolak()->create();

        $this->get($this->url())->assertSee('Nota bukan untuk cetak poster A1.')->assertDontSee('name="nota"', false);
    }

    public function test_setelah_dibayar_menampilkan_pengambil_dan_bukti(): void
    {
        $submission = Submission::factory()->for($this->group)->sudahDiambil()->create();
        Storage::disk('local')->put('bukti/a.jpg', 'tanda terima');
        Payment::factory()->create([
            'submission_id' => $submission->id,
            'pengambil_nama' => 'Ani Lestari',
            'dibayar_pada' => '2027-01-15 10:05:00',
            'bukti_path' => 'bukti/a.jpg',
        ]);

        $this->get($this->url())
            ->assertSee('15/01/2027 10:05')
            ->assertSee('Ani Lestari')
            ->assertSee($this->url().'/berkas/bukti', false);

        $this->get($this->url().'/berkas/bukti')->assertOk()->assertStreamedContent('tanda terima');
    }

    public function test_setelah_ditransfer_nomor_rekening_disamarkan(): void
    {
        $submission = Submission::factory()->for($this->group)->sudahDitransfer()->create(['no_rekening' => '0099887766']);
        Payment::factory()->transfer()->create(['submission_id' => $submission->id]);

        $this->get($this->url())->assertSee('7766')->assertDontSee('0099887766');
    }

    public function test_tautan_hanya_membuka_file_milik_kelompoknya(): void
    {
        $this->post($this->url(), $this->form());
        $other = Group::factory()->create();

        $this->get($this->url().'/berkas/nota')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get("/k/{$other->token}/berkas/nota")->assertNotFound();
        $this->get($this->url().'/berkas/bukti')->assertNotFound();
        $this->get($this->url().'/berkas/lain')->assertNotFound();
    }

    public function test_pembatasan_dihitung_per_tautan(): void
    {
        $other = Group::factory()->create();

        for ($i = 0; $i < 60; $i++) {
            $this->get($this->url())->assertOk();
        }

        $this->get($this->url())->assertTooManyRequests()->assertSee('Terlalu banyak permintaan');
        $this->get("/k/{$other->token}")->assertOk();
    }

    private function url(): string
    {
        return "/k/{$this->group->token}";
    }

    /** @return array<string, mixed> */
    private function form(): array
    {
        return [
            'judul_poster' => 'Poster Energi Surya',
            'whatsapp' => '0812-3456-7890',
            'tanggal_cetak' => today()->subDay()->format('Y-m-d'),
            'percetakan' => 'Cetak Jaya',
            'nomor_nota' => 'INV-1',
            'nominal_nota' => '85000',
            'metode' => 'tunai',
            'nota' => UploadedFile::fake()->image('nota.jpg'),
            'poster' => UploadedFile::fake()->image('poster.png'),
            'setuju_aturan' => '1',
        ];
    }

    /** @return array<string, string> */
    private function rekening(): array
    {
        return ['bank' => 'BCA', 'no_rekening' => '0012 345 678', 'pemilik_rekening' => 'Ani Lestari'];
    }
}
