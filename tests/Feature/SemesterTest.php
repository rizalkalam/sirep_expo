<?php

namespace Tests\Feature;

use App\Actions\ApproveClaim;
use App\Actions\RecordPayment;
use App\Actions\StartPayment;
use App\Actions\StartSemester;
use App\Actions\SubmitClaim;
use App\Actions\UpdateSettings;
use App\Enums\PaymentMethod;
use App\Enums\PaymentMethodOption;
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
use App\Support\GroupImport;
use App\Support\Message;
use App\Support\PaymentDetails;
use App\Support\Recap;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SemesterTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $panitia;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo('2027-02-01 10:00:00');
        Semester::factory()->create([
            'kode' => 20261, 'plafon' => 75000, 'kas_awal' => 1000000, 'metode_bayar' => PaymentMethodOption::Keduanya,
            'batas_pengajuan' => null, 'batas_pengambilan' => null, 'batas_sanggahan' => null,
        ]);
        $this->admin = User::factory()->create();
        $this->panitia = User::factory()->role(UserRole::Panitia)->create();
    }

    public function test_semester_baru_menyalin_pengaturan_dan_menutup_yang_lama(): void
    {
        $old = Semester::current();
        $old->update(['batas_pengajuan' => '2027-01-10', 'batas_pengambilan' => '2027-03-01', 'kontak' => '0812', 'jadwal_pengambilan' => 'Senin', 'tempat_pengambilan' => 'Sekretariat']);
        Submission::factory()->create();
        Submission::factory(2)->disetujui()->create();

        $this->actingAs($this->admin);
        $this->get('/panitia/semester/baru')->assertOk()
            ->assertSeeInOrder(['Belum diperiksa', '1', 'Belum dibayar', '2'])->assertSee('Genap 2026/2027');
        $this->post('/panitia/semester', ['kode' => '20262'])->assertSessionHasErrors('konfirmasi');
        $this->assertDatabaseCount('semesters', 1);

        $this->post('/panitia/semester', ['kode' => '20262', 'konfirmasi' => '1'])->assertRedirect('/panitia/pengaturan')->assertSessionHas('success');

        $new = Semester::current();
        $this->assertSame([20262, 'RB-20262-', 75000, 1000000, '0812', 'Senin', 'Sekretariat', PaymentMethodOption::Keduanya], [
            $new->kode, $new->awalan_bukti, $new->plafon, $new->kas_awal, $new->kontak, $new->jadwal_pengambilan, $new->tempat_pengambilan, $new->metode_bayar,
        ]);
        // Tanggal yang sudah lewat tidak disalin, supaya pengajuan semester baru tidak langsung tertutup.
        $this->assertNull($new->batas_pengajuan);
        $this->assertSame('2027-03-01', $new->batas_pengambilan->format('Y-m-d'));
        $this->assertSame('2027-02-01 10:00:00', $old->fresh()->berakhir_pada->format('Y-m-d H:i:s'));

        $log = ActivityLog::where('aksi', 'start_semester')->sole();
        $this->assertSame([$this->admin->id, null], [$log->user_id, $log->submission_id]);
        $this->assertSame(['Semester lama' => 'Ganjil 2026/2027', 'Semester baru' => 'Genap 2026/2027', 'Belum diperiksa' => 1, 'Belum dibayar' => 2], $log->details());

        // Klik kedua tidak membuat semester lagi.
        $this->post('/panitia/semester', ['kode' => '20262', 'konfirmasi' => '1'])->assertSessionHasErrors('kode');
        $this->assertDatabaseCount('semesters', 2);
    }

    public function test_hanya_admin_yang_memulai_semester_dan_harus_maju(): void
    {
        $this->actingAs($this->panitia);
        $this->get('/panitia/semester/baru')->assertForbidden();
        $this->post('/panitia/semester', ['kode' => '20262', 'konfirmasi' => '1'])->assertForbidden();

        foreach ([20261, 20252, 20263, 20260] as $code) {
            try {
                app(StartSemester::class)->handle($this->admin, $code);
                $this->fail("Kode {$code} seharusnya ditolak.");
            } catch (ActionNotAllowed) {
                $this->assertSame(20261, Semester::current()->kode);
            }
        }

        $this->expectException(AuthorizationException::class);
        app(StartSemester::class)->handle($this->panitia, 20262);
    }

    public function test_nomor_bukti_mulai_lagi_dan_nomor_lama_tidak_berubah(): void
    {
        $first = $this->submit(Group::factory()->create());
        $late = Group::factory()->create();
        $this->startNext();

        $this->assertSame('RB-20262-001', $this->submit(Group::factory()->create())->no_bukti);
        $this->assertSame('RB-20262-002', $this->submit(Group::factory()->create())->no_bukti);
        // Kelompok semester lama yang masih boleh mengajukan melanjutkan nomor semesternya.
        $this->assertSame('RB-002', $this->submit($late)->no_bukti);
        $this->assertSame('RB-001', $first->fresh()->no_bukti);
    }

    public function test_nama_kelompok_boleh_sama_di_semester_lain(): void
    {
        $line = 'Basis Data;A;2024;Kelompok 1;Budi;0012';
        $this->assertSame(1, GroupImport::run($line));
        $old = Group::sole();
        $this->startNext();

        $this->assertCount(1, GroupImport::preview($line)['new']);
        $this->assertSame([1, 0], [GroupImport::run($line), GroupImport::run($line)]);
        $this->assertSame([$old->semester_id, Semester::current()->id], Group::orderBy('id')->pluck('semester_id')->all());

        $data = ['mata_kuliah' => 'Basis Data', 'kelas' => 'A', 'angkatan' => '2024', 'nama' => 'Kelompok 1', 'perwakilan_nama' => 'Budi', 'perwakilan_nim' => '0012'];
        $this->actingAs($this->admin);
        $this->post('/panitia/kelompok', $data)->assertSessionHasErrors('nama');
        // Mengubah kelompok lama dicek di semesternya sendiri, lalu kembali ke daftar semester itu.
        $this->put("/panitia/kelompok/{$old->id}", ['perwakilan_nama' => 'Ani'] + $data)->assertSessionHasNoErrors()->assertRedirect('/panitia/kelompok?semester=20261');
        $this->assertSame('Ani', $old->fresh()->perwakilan_nama);
    }

    public function test_pengajuan_lama_memakai_pengaturan_semesternya_sendiri(): void
    {
        $submission = Submission::factory()->create(['nominal_nota' => 200000]);
        $empty = Group::factory()->create();
        $this->startNext();
        app(UpdateSettings::class)->handle($this->admin, ['plafon' => 100000, 'metode_bayar' => 'transfer', 'kontak' => 'baru']);

        $this->actingAs($this->panitia)->get("/panitia/pengajuan/{$submission->id}")->assertSee('Rp75.000')->assertDontSee('Rp100.000')->assertSee('Ganjil 2026/2027');
        $this->get("/k/{$empty->token}")->assertSee('Rp75.000')->assertDontSee('Rp100.000');

        $approved = app(ApproveClaim::class)->handle($submission, $this->panitia, 0, 75000);
        $this->assertSame(75000, $approved->nominal_disetujui);
        $this->assertSame(PaymentMethod::Tunai, $this->pay($approved, $this->admin)->metode);

        $new = Submission::factory()->create(['nominal_nota' => 200000]);
        $this->assertSame(100000, app(ApproveClaim::class)->handle($new, $this->panitia, 0, 100000)->nominal_disetujui);
    }

    public function test_pembayaran_semester_lama_biasa_tujuh_hari_lalu_wajib_alasan(): void
    {
        $submissions = Submission::factory(3)->disetujui()->create();
        $this->startNext();

        $this->travelTo('2027-02-08 23:59:00');
        $this->pay($submissions[0], $this->panitia);

        $this->travelTo('2027-02-09 00:00:01');
        foreach ([fn () => $this->pay($submissions[1], $this->panitia), fn () => $this->pay($submissions[1], $this->admin)] as $attempt) {
            try {
                $attempt();
                $this->fail('Seharusnya ditolak.');
            } catch (ActionNotAllowed) {
                $this->assertSame(SubmissionStatus::Disetujui, $submissions[1]->fresh()->status);
            }
        }

        $this->assertSame('Kelompok baru bisa datang', $this->pay($submissions[1], $this->panitia, 'Kelompok baru bisa datang')->alasan_telat);
        $this->assertSame('Sakit', $this->pay($submissions[2], $this->admin, 'Sakit')->alasan_telat);

        // Pengajuan semester baru tidak ikut terkena.
        $this->pay(Submission::factory()->disetujui()->create(), $this->panitia);
    }

    /** Diputuskan pemilik proyek 1 Jan 2027: yang sudah lewat batas tidak terbuka lagi saat semester berganti. */
    public function test_batas_pengambilan_semester_lama_tidak_berubah_saat_berganti(): void
    {
        $semester = Semester::current();
        $semester->update(['batas_pengambilan' => '2027-02-20']);
        $submission = Submission::factory()->disetujui()->create();
        $this->startNext();
        $this->assertSame('2027-02-20', $semester->fresh()->paymentDeadline()->format('Y-m-d'));

        $this->travelTo('2027-02-20 23:00:00');
        $this->pay($submission, $this->panitia);
        $this->travelTo('2027-02-21 00:00:01');
        $this->assertTrue($semester->fresh()->isPaymentLate());

        $semester->update(['batas_pengambilan' => '2027-01-15']);
        $this->assertSame('2027-01-15', $semester->fresh()->paymentDeadline()->format('Y-m-d'));
        [$message] = Message::forSubmission(Submission::factory()->for(Group::factory()->state(['semester_id' => $semester->id]))->disetujui()->create(['approved_at' => '2027-01-10']), $semester->fresh());
        $this->assertStringContainsString('15/01/2027', $message->text);
        $this->assertStringContainsString('22/01/2027 dianggap tidak diminta', $message->text);
    }

    public function test_yang_sudah_lewat_batas_tetap_wajib_alasan_setelah_semester_berganti(): void
    {
        Semester::current()->update(['batas_pengambilan' => '2027-01-15']);
        $submission = Submission::factory()->disetujui()->create(['approved_at' => '2027-01-10']);
        $this->startNext();

        try {
            $this->pay($submission, $this->panitia);
            $this->fail('Seharusnya ditolak.');
        } catch (ActionNotAllowed) {
            $this->assertSame(SubmissionStatus::Disetujui, $submission->fresh()->status);
        }

        $this->assertSame('Panitia terlambat', $this->pay($submission, $this->panitia, 'Panitia terlambat')->alasan_telat);
    }

    public function test_tidak_diambil_lebih_dari_tujuh_hari_dianggap_tidak_diminta(): void
    {
        Semester::current()->update(['batas_pengambilan' => '2027-02-10']);
        $submission = Submission::factory()->disetujui()->create();
        $paid = Payment::factory()->create()->submission;
        $url = "/k/{$submission->group->token}";
        $this->actingAs($this->panitia);

        $this->get($url)->assertSee('17/02/2027')->assertDontSee('Dianggap tidak diminta');

        $this->travelTo('2027-02-17 23:59:00');
        $this->assertFalse($submission->fresh()->isForfeited());
        $this->get($url)->assertSee('Batas pengambilan sudah lewat')->assertSee('17/02/2027')->assertDontSee('Dianggap tidak diminta');

        $this->travelTo('2027-02-18 00:00:01');
        $this->assertTrue($submission->fresh()->isForfeited());
        $this->assertFalse($paid->fresh()->isForfeited());
        // Statusnya tidak berubah, jadi masih bisa dibayar dengan alasan.
        $this->assertSame(SubmissionStatus::Disetujui, $submission->fresh()->status);
        $this->get($url)->assertSee('Dianggap tidak diminta')->assertDontSee('Ambil uang sesuai jadwal');
        $this->get("/panitia/pengajuan/{$submission->id}/bayar")->assertSee('Dianggap tidak diminta')->assertSee('alasan wajib diisi')->assertSee('Proses bayar</button>', false);
        $this->get("/panitia/pengajuan/{$submission->id}")->assertSee('Dianggap tidak diminta');
        // Sekali di tabel laptop dan sekali di kartu HP.
        $this->assertSame(2, substr_count($this->get('/panitia/pengajuan')->getContent(), 'Dianggap tidak diminta'));
        $this->assertSame(['unreviewed' => 0, 'unpaid' => 0, 'forfeited' => 1], Semester::current()->pending());

        $this->actingAs($this->admin)->get('/panitia/semester/baru')->assertOk()
            ->assertSee('Dianggap tidak diminta')->assertSee('Batas pengambilan 10/02/2027 sudah lewat')->assertDontSee('Masih ada yang belum selesai');

        // Disetujui setelah batasnya lewat: kelompok belum sempat mengambil, jadi bukan dianggap tidak diminta.
        $late = Submission::factory()->disetujui()->create();
        $this->assertFalse($late->isForfeited());
        $this->assertTrue($late->group->semester->isPaymentLate());
        $this->assertStringNotContainsString('tidak diminta', Message::forSubmission($late, Semester::current())[0]->text);
        $this->assertSame('Izin', $this->pay(Submission::factory()->disetujui()->create(['approved_at' => '2027-02-05']), $this->panitia, 'Izin')->alasan_telat);

        // Batas yang diundur admin membatalkannya.
        Semester::current()->update(['batas_pengambilan' => '2027-02-20']);
        $this->assertFalse($submission->fresh()->isForfeited());
        $this->pay($submission, $this->panitia);
    }

    public function test_aturan_tidak_diminta_diumumkan_ke_kelompok(): void
    {
        Semester::current()->update(['batas_pengambilan' => '2027-02-10']);

        $this->get('/')->assertOk()->assertSee('7 hari setelah batas pengambilan')->assertSee('dianggap tidak diminta');
    }

    public function test_tautan_lama_biasa_lalu_hanya_dibaca_lalu_mati(): void
    {
        $revision = Submission::factory()->perluRevisi()->create(['judul_poster' => 'Poster Revisi']);
        $rejected = Submission::factory()->ditolak()->create();
        $empty = Group::factory()->create(['nama' => 'Kelompok Kosong']);
        Storage::disk('local')->put($revision->nota_path, 'x');
        $url = fn (Group $group): string => "/k/{$group->token}";
        $this->startNext();

        $this->travelTo('2027-02-08 23:59:00');
        $this->get($url($revision->group))->assertOk()->assertSee('Kirim perbaikan')->assertDontSee('hanya bisa dibaca');
        $this->get($url($empty))->assertOk()->assertSee('name="judul_poster"', false);
        $this->post($url($rejected->group).'/sanggahan', ['sanggahan' => 'Mohon dicek'])->assertSessionHas('success');
        $rejected->disputes()->update(['dijawab_pada' => now()]);

        $this->travelTo('2027-02-09 00:00:01');
        $this->get($url($revision->group))->assertOk()->assertSee('hanya bisa dibaca')->assertDontSee('lalu kirim lagi')->assertSee('Poster Revisi')->assertDontSee('name="judul_poster"', false);
        $this->get($url($empty))->assertOk()->assertSee('hanya bisa dibaca')->assertDontSee('name="judul_poster"', false);
        $this->get($url($rejected->group))->assertOk()->assertDontSee('name="sanggahan"', false);
        $this->get($url($revision->group).'/berkas/nota')->assertOk();
        $this->post($url($empty), $this->form())->assertSessionHas('error');
        $this->put($url($revision->group), $this->form())->assertSessionHas('error');
        $this->post($url($rejected->group).'/sanggahan', ['sanggahan' => 'Lagi'])->assertSessionHas('error');
        $this->assertFalse($empty->submission()->exists());
        $this->assertSame(SubmissionStatus::PerluRevisi, $revision->fresh()->status);
        $this->assertSame(1, $rejected->disputes()->count());
        // Foto yang terlanjur diunggah dibuang lagi.
        $this->assertSame([$revision->nota_path], Storage::disk('local')->allFiles());

        $this->travelTo('2027-03-03 23:59:00');
        $this->get($url($revision->group))->assertOk();

        $this->travelTo('2027-03-04 00:00:01');
        foreach ([$this->get($url($revision->group)), $this->get($url($revision->group).'/berkas/nota'), $this->put($url($revision->group), $this->form())] as $response) {
            $response->assertStatus(410)->assertSee('Semester ini sudah ditutup')->assertHeader('Cache-Control', 'no-store, private')
                ->assertDontSee('Poster Revisi')->assertDontSee($revision->group->nama)->assertDontSee($revision->no_bukti);
        }
        // Datanya tetap ada di panel.
        $this->actingAs($this->panitia)->get("/panitia/pengajuan/{$revision->id}")->assertOk()->assertSee('Poster Revisi');
        $this->get('/k/'.str_repeat('z', 40))->assertNotFound();
    }

    public function test_panel_menampilkan_semester_aktif_dan_bisa_melihat_yang_lama(): void
    {
        $old = Submission::factory()->create(['judul_poster' => 'Poster Lama', 'nominal_nota' => 11000]);
        Payment::factory()->create();
        Group::factory()->create(['nama' => 'Lama Belum']);
        $this->startNext();
        Submission::factory()->create(['judul_poster' => 'Poster Baru', 'nominal_nota' => 22000]);
        Group::factory()->create(['nama' => 'Baru Belum']);
        $this->actingAs($this->admin);

        $this->get('/panitia')->assertSee('Rp22.000')->assertDontSee('Rp11.000')
            // Yang tertinggal di semester lama diingatkan.
            ->assertSee('Ganjil 2026/2027')->assertSee('1 belum diperiksa');
        $this->get('/panitia?semester=20261')->assertSee('Rp11.000')->assertDontSee('Rp22.000')->assertSee('Rp925.000')
            ->assertSee(e(route('panitia.pengajuan.index', ['semester' => 20261, 'status' => 'diajukan'])), false)
            ->assertSee(route('panitia.rekap.index', ['semester' => 20261]));

        $this->get('/panitia/pengajuan')->assertSee('Poster Baru')->assertDontSee('Poster Lama')->assertSee('1 dari 2 kelompok');
        $this->get('/panitia/pengajuan?semester=20261&status=diajukan')->assertSee('Poster Lama')->assertDontSee('Poster Baru')->assertSee('2 dari 3 kelompok')
            ->assertSee(e('semester=20261&status=disetujui'), false);
        $this->get("/panitia/pengajuan/{$old->id}")->assertSee(route('panitia.pengajuan.index', ['semester' => 20261]));

        $this->get('/panitia/kelompok')->assertSee('Baru Belum')->assertDontSee('Lama Belum');
        $this->get('/panitia/kelompok?semester=20261')->assertSee('Lama Belum')->assertDontSee('Baru Belum')->assertSee(route('panitia.kelompok.tautan', ['semester' => 20261]));

        $this->get('/panitia/rekap')->assertSee('Rp1.000.000')->assertDontSee('Rp925.000');
        $this->get('/panitia/rekap?semester=20261')->assertSee('Rp925.000')->assertSee(route('panitia.rekap.ekspor', ['semester' => 20261]));
        $this->get('/panitia/rekap/ekspor?semester=20261')->assertDownload('rekap-reimburse-20261-2027-02-01.xlsx');

        $this->get('/panitia?semester=19991')->assertNotFound();
        $this->get('/panitia?semester=abc')->assertNotFound();
        $this->get('/panitia?semester[]=20261')->assertNotFound();
    }

    public function test_kas_setiap_semester_terpisah(): void
    {
        $old = Semester::current();
        Payment::factory()->create();
        $this->startNext();
        $this->actingAs($this->panitia);

        $this->assertSame([925000, 1], [Recap::of($old->fresh())->expectedCash(), Recap::of($old->fresh())->receipts]);
        $this->assertSame([1000000, 0], [Recap::of(Semester::current())->expectedCash(), Recap::of(Semester::current())->receipts]);

        // Di hari yang sama kas kedua semester bisa ditutup sendiri-sendiri.
        $this->post('/panitia/rekap', ['semester' => '20261', 'kas_dihitung' => '925000', 'tanda_terima_dihitung' => '1'])->assertRedirect('/panitia/rekap?semester=20261')->assertSessionHas('success');
        $this->post('/panitia/rekap', ['semester' => '20262', 'kas_dihitung' => '1000000', 'tanda_terima_dihitung' => '0'])->assertRedirect('/panitia/rekap')->assertSessionHas('success');
        $this->assertSame([925000, 1000000], CashClosing::orderBy('id')->pluck('kas_seharusnya')->all());
        $this->get('/panitia/rekap')->assertSee('name="semester" value="20262"', false);
    }

    public function test_formulir_pengaturan_yang_basi_tidak_menimpa_semester_baru(): void
    {
        $data = ['plafon' => '50000', 'kas_awal' => '1000000', 'metode_bayar' => 'tunai'];
        $this->actingAs($this->admin)->get('/panitia/pengaturan')->assertSee('Ganjil 2026/2027')->assertSee('name="semester" value="20261"', false);
        $this->startNext();

        $this->from('/panitia/pengaturan')->put('/panitia/pengaturan', ['semester' => '20261'] + $data)->assertRedirect('/panitia/pengaturan')->assertSessionHas('error');
        $this->assertSame([75000, 75000], Semester::orderBy('id')->pluck('plafon')->all());

        // Alasan hanya wajib jika semester ini sendiri sudah punya persetujuan atau tunai.
        Payment::factory()->create(['submission_id' => Submission::factory()->sudahDiambil()->for(Group::factory()->state(['semester_id' => Semester::orderBy('id')->first()->id]))]);
        $this->put('/panitia/pengaturan', ['semester' => '20262', 'kas_awal' => '7'] + $data)->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertSame([75000, 50000], Semester::orderBy('id')->pluck('plafon')->all());
    }

    public function test_nota_yang_sama_diperiksa_di_semua_semester(): void
    {
        $old = Submission::factory()->create(['nomor_nota' => 'INV-1']);
        $this->startNext();
        $new = Submission::factory()->create(['nomor_nota' => 'INV-1']);

        $this->actingAs($this->panitia)->get("/panitia/pengajuan/{$new->id}")->assertSee('Kemungkinan nota sama')->assertSee($old->no_bukti);
    }

    /** Sanggahan semester lama masih harus dijawab, jadi daftarnya tidak dipisah. */
    public function test_sanggahan_semester_lama_tetap_terlihat(): void
    {
        $old = Submission::factory()->ditolak()->create();
        $old->disputes()->create(['isi' => 'Belum adil']);
        $this->startNext();

        $this->actingAs($this->panitia)->get('/panitia/sanggahan')->assertSee('Belum adil');
    }

    private function startNext(): Semester
    {
        return app(StartSemester::class)->handle($this->admin, 20262);
    }

    private function submit(Group $group): Submission
    {
        Storage::disk('local')->put('nota/a.jpg', 'a');
        Storage::disk('local')->put('poster/a.jpg', 'a');

        return app(SubmitClaim::class)->handle($group, [
            'judul_poster' => 'Poster', 'whatsapp' => '081200001111', 'tanggal_cetak' => '2027-01-01', 'percetakan' => 'Cetak',
            'nominal_nota' => 80000, 'setuju_aturan' => true,
        ], 'nota/a.jpg', 'poster/a.jpg');
    }

    private function pay(Submission $submission, User $user, ?string $lateReason = null): Payment
    {
        Storage::disk('local')->put('bukti/a.jpg', 'a');
        app(StartPayment::class)->handle($submission, $user);

        return app(RecordPayment::class)->handle($submission, $user, new PaymentDetails(
            metode: PaymentMethod::Tunai, buktiPath: 'bukti/a.jpg', notaAsliDiterima: true,
            pengambilNama: $submission->perwakilan_nama, pengambilNim: $submission->perwakilan_nim, alasanTelat: $lateReason,
        ));
    }

    /** @return array<string, mixed> */
    private function form(): array
    {
        return [
            'judul_poster' => 'Poster Kiriman', 'whatsapp' => '081200001111', 'tanggal_cetak' => '2027-01-01', 'percetakan' => 'Cetak',
            'nominal_nota' => '80000', 'metode' => 'tunai', 'setuju_aturan' => '1',
            'nota' => UploadedFile::fake()->image('nota.jpg'), 'poster' => UploadedFile::fake()->image('poster.jpg'),
        ];
    }
}
