<?php

namespace Tests\Feature;

use App\Actions\UpdateSettings;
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
use App\Support\GroupLinksFile;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class PanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_hak_akses_sesuai_tabel_peran(): void
    {
        $submission = Submission::factory()->create();
        $all = ['admin', 'panitia'];

        $table = [
            'view' => $all,
            'viewBankAccount' => $all,
            'review' => $all,
            'pay' => $all,
            'closeCash' => $all,
            'communicate' => $all,
            'export' => $all,
            'voidPayment' => ['admin'],
            'payLate' => ['admin'],
        ];

        foreach (UserRole::cases() as $role) {
            $user = User::factory()->role($role)->create();
            $inactive = User::factory()->role($role)->inactive()->create();

            foreach ($table as $ability => $roles) {
                $this->assertSame(in_array($role->value, $roles, true), Gate::forUser($user)->allows($ability, $submission), "{$role->value} {$ability}");
                $this->assertFalse(Gate::forUser($inactive)->allows($ability, $submission));
            }

            foreach ([['update', Semester::class], ['viewAny', Group::class], ['viewAny', User::class]] as [$ability, $model]) {
                $this->assertSame($role === UserRole::Admin, Gate::forUser($user)->allows($ability, $model));
                $this->assertFalse(Gate::forUser($inactive)->allows($ability, $model));
            }
        }
    }

    public function test_halaman_admin_hanya_bisa_dipakai_admin(): void
    {
        $group = Group::factory()->create();
        $account = User::factory()->create();
        $routes = [
            ['get', '/panitia/pengaturan'], ['put', '/panitia/pengaturan'],
            ['get', '/panitia/kelompok'], ['post', '/panitia/kelompok'], ['get', '/panitia/kelompok/tambah'],
            ['get', '/panitia/kelompok/impor'], ['post', '/panitia/kelompok/impor'], ['get', '/panitia/kelompok/tautan'],
            ['get', "/panitia/kelompok/{$group->id}/ubah"], ['put', "/panitia/kelompok/{$group->id}"],
            ['put', "/panitia/kelompok/{$group->id}/tautan"], ['delete', "/panitia/kelompok/{$group->id}"],
            ['get', '/panitia/akun'], ['post', '/panitia/akun'], ['get', '/panitia/akun/tambah'],
            ['get', "/panitia/akun/{$account->id}/ubah"], ['put', "/panitia/akun/{$account->id}"],
        ];

        foreach ($routes as [$method, $url]) {
            $this->app['auth']->forgetGuards();
            $this->{$method}($url)->assertRedirect('/panitia/login');
        }

        $this->actingAs(User::factory()->role(UserRole::Panitia)->create());
        $this->get('/panitia')->assertOk()->assertDontSee('Pengaturan');
        foreach ($routes as [$method, $url]) {
            $this->{$method}($url)->assertForbidden();
        }
        $this->assertModelExists($group);

        $this->actingAs(User::factory()->create());
        $this->get('/panitia')->assertOk()->assertSee('Pengaturan');
        foreach ($routes as [$method, $url]) {
            if ($method === 'get') {
                $this->get($url)->assertOk();
            }
        }
    }

    public function test_login_logout_dan_sandi_salah(): void
    {
        $user = User::factory()->create(['email' => 'a@contoh.test']);

        $this->post('/panitia/login', ['email' => 'a@contoh.test', 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->get('/panitia/kelompok');
        $this->post('/panitia/login', ['email' => 'a@contoh.test', 'password' => 'password'])->assertRedirect('/panitia/kelompok');
        $this->assertAuthenticatedAs($user);
        $this->get('/panitia/login')->assertRedirect('/panitia');

        $this->post('/panitia/logout')->assertRedirect('/panitia/login');
        $this->assertGuest();
    }

    public function test_login_dibatasi_lima_percobaan_per_email(): void
    {
        User::factory()->create(['email' => 'a@contoh.test']);
        User::factory()->create(['email' => 'b@contoh.test']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/panitia/login', ['email' => 'a@contoh.test', 'password' => 'salah']);
        }

        $this->post('/panitia/login', ['email' => 'a@contoh.test', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Akun lain dari Wi-Fi yang sama tidak ikut terblokir.
        $this->post('/panitia/login', ['email' => 'b@contoh.test', 'password' => 'password'])->assertRedirect('/panitia');
    }

    public function test_email_login_yang_terlalu_panjang_ditolak_sebelum_formatnya_diperiksa(): void
    {
        $this->post('/panitia/login', ['email' => str_repeat('é', 300), 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Email maksimal 255 karakter.']);
        $this->assertCount(1, session('errors')->get('email'));
        $this->assertGuest();
    }

    public function test_setiap_kartu_dasbor_membuka_datanya(): void
    {
        foreach (SubmissionStatus::cases() as $status) {
            Submission::factory()->create(['status' => $status, 'judul_poster' => "Poster {$status->value}."]);
        }
        Group::factory()->create(['nama' => 'Belum Kirim']);
        $submitted = Submission::first()->group->nama;

        $this->actingAs(User::factory()->create());
        $dashboard = $this->get('/panitia')->assertOk()->assertSee(route('panitia.kelompok.index', ['pengajuan' => 'belum']));

        foreach (SubmissionStatus::cases() as $status) {
            $url = route('panitia.pengajuan.index', ['status' => $status->value]);
            $dashboard->assertSee($url);
            $list = $this->get($url)->assertOk()->assertSee("Poster {$status->value}.");

            foreach (SubmissionStatus::cases() as $other) {
                if ($other !== $status) {
                    $list->assertDontSee("Poster {$other->value}.");
                }
            }

            // Saringan yang sedang dipakai selalu terlihat, termasuk dua status yang tergabung di "Sudah dibayar".
            $this->assertSame(1, substr_count($list->getContent(), 'aria-current="true"'));
        }

        $this->get('/panitia/kelompok?pengajuan=belum')->assertSee('Belum Kirim')->assertDontSee("{$submitted}<", false);
        $this->get('/panitia/kelompok?pengajuan=sudah')->assertSee("{$submitted}<", false)->assertDontSee('Belum Kirim');
    }

    /** Daftar kelompok hanya untuk admin, jadi panitia tidak diberi tautan yang berujung 403. */
    public function test_kartu_belum_mengajukan_tidak_ditautkan_untuk_panitia(): void
    {
        $this->actingAs(User::factory()->role(UserRole::Panitia)->create());

        $this->get('/panitia')->assertOk()->assertSee('Belum mengajukan')
            ->assertSee(route('panitia.pengajuan.index', ['status' => 'diajukan']))
            ->assertDontSee('/panitia/kelompok');
    }

    public function test_akun_nonaktif_tidak_bisa_masuk_dan_langsung_dikeluarkan(): void
    {
        $user = User::factory()->inactive()->create(['email' => 'a@contoh.test']);
        $this->post('/panitia/login', ['email' => 'a@contoh.test', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Dinonaktifkan ketika sedang masuk.
        $this->actingAs($user)->get('/panitia')->assertRedirect('/panitia/login');
        $this->assertGuest();
    }

    public function test_admin_menyimpan_pengaturan(): void
    {
        $this->actingAs(User::factory()->create());
        $data = ['plafon' => '80000', 'kas_awal' => '500000', 'metode_bayar' => 'transfer', 'batas_pengajuan' => '2027-01-15', 'kontak' => '0812'];

        $this->put('/panitia/pengaturan', $data)->assertSessionHasNoErrors()->assertSessionHas('success');
        $semester = Semester::current();
        $this->assertSame([80000, 500000, 'transfer', '2027-01-15'], [
            $semester->plafon, $semester->kas_awal, $semester->metode_bayar->value, $semester->batas_pengajuan->format('Y-m-d'),
        ]);

        $this->put('/panitia/pengaturan', ['plafon' => '-1', 'metode_bayar' => 'cek'] + $data)->assertSessionHasErrors(['plafon', 'metode_bayar']);
        $this->put('/panitia/pengaturan', ['plafon' => ''] + $data)->assertSessionHasErrors('plafon');
    }

    /** Aturan uang nomor 3, diubah pemilik proyek 31 Des 2026: plafon tidak lagi terkunci. */
    public function test_plafon_baru_tidak_mengubah_yang_sudah_disetujui_atau_dibayar(): void
    {
        Semester::factory()->create(['plafon' => 75000]);
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $old = Submission::factory()->create(['nominal_nota' => 120000]);
        $this->post("/panitia/pengajuan/{$old->id}/setujui", ['biaya_tidak_diganti' => 0, 'maksimal_diganti' => 75000]);
        $paid = Submission::factory()->sudahDiambil()->create();
        $waiting = Submission::factory()->create(['nominal_nota' => 120000]);

        $this->put('/panitia/pengaturan', ['plafon' => '100000', 'alasan_plafon' => 'Harga cetak naik', 'kas_awal' => '1', 'metode_bayar' => 'tunai'])
            ->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertSame([100000, 75000, 75000], [Semester::current()->plafon, $old->fresh()->nominal_disetujui, $paid->fresh()->nominal_disetujui]);

        $this->post("/panitia/pengajuan/{$waiting->id}/setujui", ['biaya_tidak_diganti' => 0, 'maksimal_diganti' => 100000]);
        $this->assertSame(100000, $waiting->fresh()->nominal_disetujui);

        // Kedua kelompok melihat plafon yang berlaku saat pengajuannya disetujui.
        $this->get("/k/{$old->group->token}")->assertSeeInOrder(['Maksimal diganti saat disetujui', 'Rp75.000']);
        $this->get("/k/{$waiting->group->token}")->assertSeeInOrder(['Maksimal diganti saat disetujui', 'Rp100.000']);

        $log = ActivityLog::where('aksi', 'update_settings')->sole();
        $this->assertSame([$admin->id, null, 'Harga cetak naik'], [$log->user_id, $log->submission_id, $log->alasan]);
        $this->assertEquals(['plafon_lama' => 75000, 'plafon_baru' => 100000], $log->data);
        $this->get('/panitia/pengaturan')->assertSee('Perubahan maksimal diganti')->assertSee('Harga cetak naik');
    }

    public function test_alasan_wajib_jika_plafon_diubah_setelah_ada_persetujuan(): void
    {
        Semester::factory()->create(['plafon' => 75000]);
        $this->actingAs(User::factory()->create());
        $data = ['plafon' => '80000', 'kas_awal' => '1', 'metode_bayar' => 'tunai', 'kontak' => 'baru'];

        // Sebelum ada persetujuan, alasan boleh kosong.
        $this->put('/panitia/pengaturan', $data)->assertSessionHasNoErrors();
        $this->assertSame(80000, Semester::current()->plafon);

        Submission::factory()->disetujui()->create();
        $this->put('/panitia/pengaturan', ['plafon' => '90000', 'alasan_plafon' => '  '] + $data)->assertSessionHasErrors('alasan_plafon');
        $this->assertSame(80000, Semester::current()->plafon);

        // Pengaturan lain tetap bisa disimpan tanpa alasan, dan tidak dicatat sebagai perubahan plafon.
        $this->put('/panitia/pengaturan', ['kontak' => 'lain'] + $data)->assertSessionHasNoErrors();
        $this->assertSame('lain', Semester::current()->kontak);
        $this->assertSame(1, ActivityLog::where('aksi', 'update_settings')->count());

        $this->expectException(ActionNotAllowed::class);
        app(UpdateSettings::class)->handle(User::factory()->create(), ['plafon' => 90000]);
    }

    public function test_perubahan_kas_awal_tercatat_dan_alasan_wajib_setelah_ada_tunai(): void
    {
        Semester::factory()->create(['plafon' => 75000, 'kas_awal' => 0]);
        $admin = User::factory()->create(['name' => 'Admin Kas']);
        $this->actingAs($admin);
        $data = ['plafon' => '75000', 'kas_awal' => '1000000', 'metode_bayar' => 'tunai', 'kontak' => 'baru'];
        $logs = fn () => ActivityLog::where('aksi', 'update_opening_cash')->orderBy('id')->get();

        // Transfer tidak memakai kas, jadi alasan masih boleh kosong.
        Payment::factory()->transfer()->create();
        $this->put('/panitia/pengaturan', $data)->assertSessionHasNoErrors();
        $this->assertSame([$admin->id, null, null], [$logs()->sole()->user_id, $logs()->sole()->submission_id, $logs()->sole()->alasan]);
        $this->assertEquals(['kas_awal_lama' => 0, 'kas_awal_baru' => 1000000], $logs()->sole()->data);

        Payment::factory()->create();
        foreach ([[], ['alasan_kas_awal' => '  ']] as $reason) {
            $this->put('/panitia/pengaturan', ['kas_awal' => '900000', ...$reason] + $data)->assertSessionHasErrors('alasan_kas_awal');
        }
        $this->assertSame(1000000, Semester::current()->kas_awal);

        // Pengaturan lain tetap bisa disimpan tanpa alasan, dan tidak dicatat sebagai perubahan kas awal.
        $this->put('/panitia/pengaturan', ['kontak' => 'lain'] + $data)->assertSessionHasNoErrors();
        $this->assertCount(1, $logs());

        $this->put('/panitia/pengaturan', ['kas_awal' => '1500000', 'alasan_kas_awal' => 'Tambahan dana jurusan'] + $data)->assertSessionHasNoErrors();
        $this->assertSame(1500000, Semester::current()->kas_awal);
        $this->assertSame('Tambahan dana jurusan', $logs()->last()->alasan);
        $this->assertSame(0, ActivityLog::where('aksi', 'update_settings')->count());
        $this->get('/panitia/pengaturan')->assertSeeInOrder(['Perubahan kas awal', 'Rp1.000.000', 'Rp1.500.000', 'Admin Kas', 'Tambahan dana jurusan']);

        $this->expectException(ActionNotAllowed::class);
        app(UpdateSettings::class)->handle($admin, ['kas_awal' => 1]);
    }

    public function test_alasan_kas_awal_wajib_setelah_kas_pernah_ditutup(): void
    {
        Semester::factory()->create(['plafon' => 75000, 'kas_awal' => 1000000]);
        CashClosing::factory()->create();
        $this->actingAs(User::factory()->create());

        $this->put('/panitia/pengaturan', ['plafon' => '80000', 'kas_awal' => '2000000', 'metode_bayar' => 'tunai'])->assertSessionHasErrors('alasan_kas_awal');

        // Alasan yang ditolak membatalkan semuanya, termasuk catatan perubahan lain di isian yang sama.
        try {
            app(UpdateSettings::class)->handle(User::factory()->create(), ['plafon' => 80000, 'kas_awal' => 2000000]);
            $this->fail('Seharusnya ditolak.');
        } catch (ActionNotAllowed) {
            $this->assertSame([75000, 1000000], [Semester::current()->plafon, Semester::current()->kas_awal]);
            $this->assertDatabaseCount('activity_logs', 0);
        }
    }

    public function test_persetujuan_ditolak_jika_plafon_berubah_saat_halaman_terbuka(): void
    {
        Semester::factory()->create(['plafon' => 100000]);
        $submission = Submission::factory()->create(['nominal_nota' => 120000]);
        $this->actingAs(User::factory()->role(UserRole::Panitia)->create());
        $url = "/panitia/pengajuan/{$submission->id}";

        $this->from($url)->post("{$url}/setujui", ['biaya_tidak_diganti' => 0, 'maksimal_diganti' => 75000])
            ->assertRedirect($url)->assertSessionHas('error');
        $this->assertSame(SubmissionStatus::Diajukan, $submission->fresh()->status);

        $this->get($url)->assertSee('name="maksimal_diganti" value="100000"', false);
    }

    public function test_bukan_admin_tidak_bisa_mengubah_pengaturan_lewat_aksi(): void
    {
        $this->expectException(AuthorizationException::class);
        app(UpdateSettings::class)->handle(User::factory()->role(UserRole::Panitia)->create(), ['plafon' => 1]);
    }

    public function test_nama_kelompok_unik_per_mata_kuliah_dan_kelas(): void
    {
        $this->actingAs(User::factory()->create());
        $data = ['mata_kuliah' => 'Basis Data', 'kelas' => 'A', 'angkatan' => '24', 'nama' => 'Kelompok 1', 'perwakilan_nama' => 'Ani', 'perwakilan_nim' => '0123'];

        $this->post('/panitia/kelompok', $data)->assertSessionHasNoErrors();
        $this->post('/panitia/kelompok', ['angkatan' => '25'] + $data)->assertSessionHasErrors('nama');
        $this->post('/panitia/kelompok', ['mata_kuliah' => 'Jaringan'] + $data)->assertSessionHasNoErrors();
        $this->post('/panitia/kelompok', ['kelas' => 'B', 'angkatan' => '25'] + $data)->assertSessionHasNoErrors();
        $this->post('/panitia/kelompok', ['mata_kuliah' => '', 'kelas' => ''] + $data)->assertSessionHasErrors(['mata_kuliah', 'kelas']);
        $this->post('/panitia/kelompok', ['angkatan' => 'abc'] + $data)->assertSessionHasErrors('angkatan');

        $this->assertSame([2024, 2024, 2025], Group::orderBy('angkatan')->pluck('angkatan')->all());
        $this->assertSame('0123', Group::first()->perwakilan_nim);
        $this->assertSame(40, strlen(Group::first()->token));
    }

    public function test_daftar_kelompok_bisa_dicari_dan_disaring(): void
    {
        $this->actingAs(User::factory()->create());
        Group::factory()->create(['mata_kuliah' => 'Basis Data', 'angkatan' => 2024, 'nama' => 'Alfa', 'perwakilan_nama' => 'Ani']);
        Group::factory()->create(['mata_kuliah' => 'Jaringan', 'angkatan' => 2025, 'nama' => 'Beta', 'perwakilan_nama' => 'Budi']);

        $this->get('/panitia/kelompok?angkatan=2024')->assertSee('Alfa')->assertDontSee('Beta');
        $this->get('/panitia/kelompok?mata_kuliah=Jaringan')->assertSee('Beta')->assertDontSee('Alfa');
        $this->get('/panitia/kelompok?cari=budi')->assertSee('Beta')->assertDontSee('Alfa');
        $this->get('/panitia/kelompok?cari=%25')->assertDontSee('Alfa')->assertDontSee('Beta');
    }

    public function test_tempel_daftar_dengan_pratinjau(): void
    {
        $this->actingAs(User::factory()->create());
        Group::factory()->create(['mata_kuliah' => 'Basis Data', 'kelas' => 'A', 'angkatan' => 2024, 'nama' => 'Kelompok 1']);
        $text = "basis data;a;24;kelompok 1;Ani;01\n Jaringan ; A ; 2025 ; Kelompok   1 ; Budi ;0123\n\nJaringan;A;25;Kelompok 1;Lain;02\r\nJaringan\tB\t26\tKelompok 3\tCitra\t0456\n24;Kelompok 4;Dewi\nJaringan;A;xx;Kelompok 5;Eka;05";

        $this->assertSame([
            'new' => [
                ['mata_kuliah' => 'Jaringan', 'kelas' => 'A', 'angkatan' => 2025, 'nama' => 'Kelompok 1', 'perwakilan_nama' => 'Budi', 'perwakilan_nim' => '0123'],
                ['mata_kuliah' => 'Jaringan', 'kelas' => 'B', 'angkatan' => 2026, 'nama' => 'Kelompok 3', 'perwakilan_nama' => 'Citra', 'perwakilan_nim' => '0456'],
            ],
            'skipped' => ['kelompok 1, basis data kelas a', 'Kelompok 1, Jaringan kelas A'],
            'invalid' => ['24;Kelompok 4;Dewi', 'Jaringan;A;xx;Kelompok 5;Eka;05'],
        ], GroupImport::preview($text));

        $this->followingRedirects()->post('/panitia/kelompok/impor', ['daftar' => $text, 'aksi' => 'pratinjau'])
            ->assertSee('2 kelompok akan dibuat')->assertSee('24;Kelompok 4;Dewi');
        $this->assertSame(1, Group::count());

        $this->followingRedirects()->post('/panitia/kelompok/impor', ['daftar' => $text, 'aksi' => 'buat'])->assertSee('2 kelompok dibuat');
        $this->assertSame(3, Group::count());
        $this->assertSame('0123', Group::where('angkatan', 2025)->sole()->perwakilan_nim);
    }

    public function test_ganti_tautan_membuat_tautan_lama_tidak_berlaku(): void
    {
        $group = Group::factory()->create();
        $this->actingAs(User::factory()->create())->put("/panitia/kelompok/{$group->id}/tautan")->assertRedirect();

        $this->assertNotSame($group->link(), $group->fresh()->link());
    }

    public function test_kelompok_yang_sudah_mengajukan_tidak_bisa_dihapus(): void
    {
        $submitted = Submission::factory()->create()->group;
        $empty = Group::factory()->create();
        $this->actingAs(User::factory()->create());

        $this->delete("/panitia/kelompok/{$submitted->id}")->assertForbidden();
        $this->delete("/panitia/kelompok/{$empty->id}")->assertRedirect('/panitia/kelompok');
        $this->assertModelExists($submitted);
        $this->assertModelMissing($empty);
    }

    public function test_perwakilan_terkunci_setelah_mengajukan_kecuali_perlu_revisi(): void
    {
        $locked = Submission::factory()->create()->group;
        $revision = Submission::factory()->perluRevisi()->create()->group;
        $this->actingAs(User::factory()->create());

        foreach ([$locked, $revision] as $group) {
            $this->put("/panitia/kelompok/{$group->id}", [
                'mata_kuliah' => 'Basis Data', 'kelas' => 'A', 'angkatan' => '2024', 'nama' => 'Baru '.$group->id, 'perwakilan_nama' => 'Baru', 'perwakilan_nim' => '0999',
            ])->assertSessionHasNoErrors();
        }

        $this->assertSame('Baru '.$locked->id, $locked->fresh()->nama);
        $this->assertNotSame('0999', $locked->fresh()->perwakilan_nim);
        $this->assertSame('0999', $revision->fresh()->perwakilan_nim);
    }

    public function test_daftar_tautan_berisi_sel_teks(): void
    {
        $group = Group::factory()->create(['nama' => '=1+1', 'perwakilan_nim' => '0123']);
        $path = GroupLinksFile::create();
        $zip = new ZipArchive;
        $zip->open($path);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        unlink($path);

        $this->assertStringContainsString('t="inlineStr"><is><t>=1+1</t>', $sheet);
        $this->assertStringContainsString('t="inlineStr"><is><t>0123</t>', $sheet);
        $this->assertStringContainsString($group->link(), $sheet);
        $this->assertStringNotContainsString('<f>', $sheet);

        $this->actingAs(User::factory()->create())->get('/panitia/kelompok/tautan')->assertDownload('tautan-kelompok.xlsx');
    }

    public function test_daftar_dan_detail_pengajuan_bisa_dicari_dan_difilter(): void
    {
        $panitia = User::factory()->role(UserRole::Panitia)->create();
        $alfa = Group::factory()->create(['nama' => 'Alfa']);
        $beta = Group::factory()->create(['nama' => 'Beta']);
        $submitted = Submission::factory()->create([
            'group_id' => $alfa,
            'no_bukti' => 'RB-001',
            'judul_poster' => 'Poster Alfa',
            'status' => SubmissionStatus::Diajukan,
        ]);
        Submission::factory()->create([
            'group_id' => $beta,
            'no_bukti' => 'RB-002',
            'judul_poster' => 'Poster Beta',
            'status' => SubmissionStatus::Ditolak,
        ]);

        $this->actingAs($panitia);
        $this->get('/panitia/pengajuan?status=diajukan')->assertOk()->assertSee('Poster Alfa')->assertDontSee('Poster Beta');
        $this->get('/panitia/pengajuan?cari=RB-002')->assertOk()->assertSee('Poster Beta')->assertDontSee('Poster Alfa');
        $this->get("/panitia/pengajuan/{$submitted->id}")
            ->assertOk()
            ->assertSee('Poster Alfa')
            ->assertSee('Riwayat');
    }

    public function test_detail_pengajuan_menampilkan_peringatan_notanya_sama(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('nota/one.jpg', 'nota');
        Storage::disk('local')->put('poster/one.jpg', 'poster');

        $first = Submission::factory()->create([
            'nomor_nota' => 'INV-123',
            'nota_hash' => hash('sha256', 'nota'),
            'nota_path' => 'nota/one.jpg',
            'poster_path' => 'poster/one.jpg',
        ]);
        $duplicate = Submission::factory()->create([
            'nomor_nota' => 'INV-123',
            'nota_hash' => hash('sha256', 'lain'),
        ]);

        $this->actingAs(User::factory()->role(UserRole::Panitia)->create())
            ->get("/panitia/pengajuan/{$first->id}")
            ->assertOk()
            ->assertSee('Kemungkinan nota sama')
            ->assertSee($duplicate->no_bukti);

        $this->get("/panitia/pengajuan/{$first->id}/berkas/nota")
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_tiga_aksi_pemeriksaan_mengubah_status_dan_menyimpan_riwayat(): void
    {
        $panitia = User::factory()->role(UserRole::Panitia)->create();
        Semester::factory()->create(['plafon' => 75000]);
        $this->actingAs($panitia);

        $approve = Submission::factory()->create(['nominal_nota' => 85000]);
        $this->post("/panitia/pengajuan/{$approve->id}/setujui", ['biaya_tidak_diganti' => 15000])
            ->assertRedirect("/panitia/pengajuan/{$approve->id}");
        $approve->refresh();
        $this->assertSame([SubmissionStatus::Disetujui, 70000, 15000], [
            $approve->status,
            $approve->nominal_disetujui,
            $approve->biaya_tidak_diganti,
        ]);
        $this->assertSame('approve_claim', $approve->activityLogs()->latest('id')->first()->aksi);
        $this->get("/panitia/pengajuan/{$approve->id}")
            ->assertSee('Pengajuan disetujui oleh '.$panitia->name)
            ->assertSeeInOrder(['Maksimal diganti:', 'Rp75.000', 'Nominal disetujui:', 'Rp70.000'])
            ->assertDontSee('approve_claim')->assertDontSee('maksimal_diganti');

        $revision = Submission::factory()->create();
        $this->post("/panitia/pengajuan/{$revision->id}/minta-revisi", ['alasan' => 'Foto nota buram'])
            ->assertRedirect("/panitia/pengajuan/{$revision->id}");
        $revision->refresh();
        $this->assertSame(SubmissionStatus::PerluRevisi, $revision->status);
        $this->assertSame('Foto nota buram', $revision->catatan);

        $reject = Submission::factory()->create();
        $this->post("/panitia/pengajuan/{$reject->id}/tolak", ['alasan' => 'Bukan cetak poster A1'])
            ->assertRedirect("/panitia/pengajuan/{$reject->id}");
        $reject->refresh();
        $this->assertSame(SubmissionStatus::Ditolak, $reject->status);
        $this->assertSame('Bukan cetak poster A1', $reject->catatan);

        foreach ([
            [$revision->id, '/minta-revisi', ['alasan' => '']],
            [$reject->id, '/tolak', ['alasan' => '']],
        ] as [$id, $action, $data]) {
            $this->from("/panitia/pengajuan/{$id}")
                ->post("/panitia/pengajuan/{$id}{$action}", $data)
                ->assertRedirect("/panitia/pengajuan/{$id}")
                ->assertSessionHasErrors();
        }
    }

    public function test_batalkan_persetujuan_dan_buka_kembali_meminta_alasan(): void
    {
        $panitia = User::factory()->role(UserRole::Panitia)->create();
        $this->actingAs($panitia);

        $approved = Submission::factory()->disetujui()->create();
        $this->post("/panitia/pengajuan/{$approved->id}/batalkan-persetujuan", ['alasan' => 'Salah hitung'])
            ->assertRedirect("/panitia/pengajuan/{$approved->id}");
        $approved->refresh();
        $this->assertSame([SubmissionStatus::PerluRevisi, null], [$approved->status, $approved->nominal_disetujui]);

        $rejected = Submission::factory()->ditolak()->create();
        $this->post("/panitia/pengajuan/{$rejected->id}/buka-kembali", ['alasan' => 'Sanggahan diterima'])
            ->assertRedirect("/panitia/pengajuan/{$rejected->id}");
        $rejected->refresh();
        $this->assertSame(SubmissionStatus::PerluRevisi, $rejected->status);
    }

    public function test_admin_mengelola_akun(): void
    {
        $this->actingAs(User::factory()->create());
        $data = ['name' => 'Sari', 'email' => 'sari@contoh.test', 'password' => 'rahasia123', 'role' => 'panitia', 'is_active' => '1'];

        $this->post('/panitia/akun', $data)->assertSessionHasNoErrors();
        $this->post('/panitia/akun', $data)->assertSessionHasErrors('email');
        $this->post('/panitia/akun', ['email' => 'x@contoh.test', 'password' => 'pendek'] + $data)->assertSessionHasErrors('password');

        $sari = User::where('email', 'sari@contoh.test')->sole();
        $this->assertSame(UserRole::Panitia, $sari->role);

        $this->put("/panitia/akun/{$sari->id}", ['password' => '', 'is_active' => '0'] + $data)->assertSessionHasNoErrors();
        $this->assertFalse($sari->fresh()->is_active);
        $this->assertTrue(Hash::check('rahasia123', $sari->fresh()->password));
    }

    public function test_admin_tidak_bisa_mengunci_diri_sendiri_dan_tetap_masuk_setelah_ganti_sandi(): void
    {
        $admin = User::factory()->create(['email' => 'a@contoh.test']);
        $this->post('/panitia/login', ['email' => 'a@contoh.test', 'password' => 'password']);

        $this->put("/panitia/akun/{$admin->id}", [
            'name' => 'Ketua', 'email' => 'a@contoh.test', 'password' => 'sandi-baru', 'role' => 'panitia', 'is_active' => '0',
        ])->assertSessionHasNoErrors();

        $admin->refresh();
        $this->assertSame([UserRole::Admin, true, 'Ketua'], [$admin->role, $admin->is_active, $admin->name]);
        $this->assertTrue(Hash::check('sandi-baru', $admin->password));

        $this->app['auth']->forgetGuards();
        $this->get('/panitia')->assertOk();
    }

    public function test_perintah_membuat_admin(): void
    {
        $this->artisan('panitia:admin')
            ->expectsQuestion('Nama', 'Ketua')
            ->expectsQuestion('Email', 'ketua@contoh.test')
            ->expectsQuestion('Kata sandi (minimal 8 karakter)', 'rahasia123')
            ->expectsQuestion('Ulangi kata sandi', 'rahasia123')
            ->assertSuccessful();

        $this->assertSame(UserRole::Admin, User::sole()->role);

        $this->artisan('panitia:admin')
            ->expectsQuestion('Nama', 'Lain')
            ->expectsQuestion('Email', 'lain@contoh.test')
            ->expectsQuestion('Kata sandi (minimal 8 karakter)', 'rahasia123')
            ->expectsQuestion('Ulangi kata sandi', 'beda12345')
            ->assertFailed();

        $this->assertSame(1, User::count());
    }
}
