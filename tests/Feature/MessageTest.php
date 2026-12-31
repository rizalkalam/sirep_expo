<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Group;
use App\Models\Payment;
use App\Models\Semester;
use App\Models\Submission;
use App\Models\User;
use App\Support\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Empat pesan dari bagian "Template pesan" di docs/PRD.md. */
class MessageTest extends TestCase
{
    use RefreshDatabase;

    private Group $group;

    protected function setUp(): void
    {
        parent::setUp();
        Semester::factory()->create([
            'plafon' => 75000,
            'batas_pengajuan' => '2027-01-15',
            'jadwal_pengambilan' => "Senin sampai Jumat,\n10.00 sampai 15.00",
            'tempat_pengambilan' => 'Sekretariat',
            'batas_pengambilan' => '2027-01-22',
            'batas_sanggahan' => '2027-01-29',
            'kontak' => '0812-1111-2222',
        ]);
        $this->group = Group::factory()->create([
            'nama' => 'Kelompok 7', 'mata_kuliah' => 'Basis Data', 'kelas' => 'A',
            'perwakilan_nama' => 'Ani', 'perwakilan_nim' => '0077',
        ]);
    }

    public function test_pengumuman_aturan_tanpa_tautan_rahasia(): void
    {
        $message = Message::announcement(Semester::current());

        $this->assertSame([], $message->missing);
        $this->assertSame(
            'Halo semuanya! Biaya cetak poster A1 akan diganti panitia maksimal Rp75.000 per kelompok. '
            .'Mohon simpan *nota asli*, foto poster yang sudah dicetak, dan tentukan *satu perwakilan* untuk pengambilan. '
            .'Isi formulir lewat tautan khusus yang dikirim panitia ke setiap kelompok, paling lambat 15/01/2027. '
            .'Aturan lengkap: '.url('/').'. Jika ada pertanyaan, hubungi 0812-1111-2222. Terima kasih!',
            $message->text,
        );

        $this->actingAs(User::factory()->role(UserRole::Panitia)->create())->get('/panitia/pesan')->assertOk()
            ->assertSee('Pengumuman aturan')
            ->assertSee('https://wa.me/?text=', false)
            ->assertDontSee($this->group->token);
    }

    public function test_jadwal_pengambilan_untuk_tunai_dan_transfer(): void
    {
        $cash = Submission::factory()->disetujui(70000)->create(['group_id' => $this->group, 'whatsapp' => '081234567890']);

        [$message] = Message::forSubmission($cash, Semester::current());
        $this->assertSame(
            'Halo Kelompok 7, Basis Data kelas A. Reimburse poster A1 sebesar Rp70.000 sudah disetujui. '
            .'Pengambilan oleh Ani: Senin sampai Jumat, 10.00 sampai 15.00, di Sekretariat. '
            .'Mohon bawa *KTM dan nota asli*. Batas akhir pengambilan 22/01/2027. Jika tidak diambil sampai 29/01/2027 dianggap tidak diminta.',
            $message->text,
        );

        $transfer = Submission::factory()->disetujui()->denganRekening()->create(['no_rekening' => '0012345678']);
        [$message] = Message::forSubmission($transfer, Semester::current());
        $this->assertStringContainsString('akan ditransfer ke rekening BCA berakhiran 5678', $message->text);
        $this->assertStringContainsString('*nota asli*', $message->text);
        $this->assertStringNotContainsString('0012345678', $message->text);
        $this->assertStringNotContainsString('KTM', $message->text);
    }

    public function test_konfirmasi_dan_jawaban_klaim_setelah_dibayar(): void
    {
        $submission = Submission::factory()->sudahDiambil(70000)->create(['group_id' => $this->group, 'no_bukti' => 'RB-007']);
        Payment::factory()->create(['submission_id' => $submission->id, 'pengambil_nama' => 'Budi', 'dibayar_pada' => '2027-01-20 10:05:00']);

        [$confirmation, $claim] = Message::forSubmission($submission, Semester::current());
        $this->assertSame(
            'Halo Kelompok 7, Basis Data kelas A. Reimburse poster A1 sebesar Rp70.000 sudah diterima oleh Budi pada 20/01/2027 10:05 '
            .'dengan nomor bukti RB-007. Jika ada yang tidak sesuai, mohon kabari kami paling lambat 29/01/2027. Terima kasih!',
            $confirmation->text,
        );
        $this->assertSame(
            'Halo, terima kasih sudah menghubungi kami. Berdasarkan catatan kami, reimburse Kelompok 7, Basis Data kelas A sudah diterima oleh Budi '
            .'pada 20/01/2027 10:05 dengan nomor bukti RB-007. Tanda terimanya kami lampirkan. '
            .'Mohon dicek dulu dengan anggota kelompok, dan kabari kami jika masih ada yang tidak sesuai.',
            $claim->text,
        );
        $this->assertSame([], $claim->missing);

        $transfer = Payment::factory()->transfer()->create()->submission;
        [$confirmation, $claim] = Message::forSubmission($transfer, Semester::current());
        $this->assertStringContainsString("sudah ditransfer ke rekening BCA atas nama {$transfer->pemilik_rekening}", $confirmation->text);
        $this->assertStringContainsString('Bukti transfernya kami lampirkan.', $claim->text);
        $this->assertStringNotContainsString($transfer->no_rekening, $confirmation->text.$claim->text);
    }

    public function test_tidak_ada_pesan_sebelum_disetujui(): void
    {
        foreach ([Submission::factory(), Submission::factory()->perluRevisi(), Submission::factory()->ditolak()] as $factory) {
            $this->assertSame([], Message::forSubmission($factory->create(), Semester::current()));
        }
    }

    public function test_peringatan_jika_pengaturan_belum_lengkap(): void
    {
        Semester::current()->update(['plafon' => 0, 'kontak' => null, 'tempat_pengambilan' => null, 'batas_sanggahan' => null]);
        $semester = Semester::current();

        $this->assertSame(['Maksimal diganti per kelompok', 'Kontak panitia'], Message::announcement($semester)->missing);
        $this->assertStringContainsString('[belum diisi]', Message::announcement($semester)->text);

        $approved = Submission::factory()->disetujui()->create();
        $this->assertSame(['Tempat pengambilan'], Message::forSubmission($approved, $semester)[0]->missing);

        $this->actingAs(User::factory()->create());
        $this->get('/panitia/pesan')->assertSee('Lengkapi Pengaturan')->assertSee('Kontak panitia');
        $this->get("/panitia/pengajuan/{$approved->id}")->assertSee('Lengkapi Pengaturan')->assertSee('Tempat pengambilan');
    }

    public function test_detail_pengajuan_punya_tombol_salin_dan_whatsapp_perwakilan(): void
    {
        $submission = Submission::factory()->disetujui()->create(['group_id' => $this->group, 'whatsapp' => '081234567890']);

        $html = $this->actingAs(User::factory()->role(UserRole::Panitia)->create())
            ->get("/panitia/pengajuan/{$submission->id}")->assertOk()
            ->assertSee('data-salin="Halo Kelompok 7', false)
            ->getContent();

        $this->assertMatchesRegularExpression('#https://wa\.me/6281234567890\?text=Halo%20Kelompok%207#', $html);
        $this->assertStringNotContainsString($this->group->token, $html);
    }

    public function test_halaman_pesan_wajib_login(): void
    {
        $this->get('/panitia/pesan')->assertRedirect('/panitia/login');
    }
}
