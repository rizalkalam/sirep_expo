<?php

namespace Tests\Feature;

use App\Enums\PaymentMethodOption;
use App\Models\Dispute;
use App\Models\Group;
use App\Models\Payment;
use App\Models\Semester;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Pilihan bahasa Inggris di beranda dan halaman kelompok. */
class LanguageTest extends TestCase
{
    use RefreshDatabase;

    /** Kata yang pasti tersisa jika ada teks yang lupa diterjemahkan. */
    private const INDONESIAN = '/\b(panitia|nota|belum|sudah|dan|atau|yang|tidak|kirim|foto|uang|untuk|pengajuan|nominal|batas|jika|nomor|nama|kelas|kelompok|aturan|sanggahan|hubungi|wajib|maksimal|tanggal|tunai)\b/i';

    private Group $group;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo('2027-02-03 10:05:00');
        // Isian bebas ditulis tanpa kata Indonesia, supaya yang tersisa hanya teks halaman.
        Semester::factory()->create(['jadwal_pengambilan' => 'Mon-Fri', 'tempat_pengambilan' => 'Room 2', 'kontak' => '081200000000']);
        $this->group = $this->group();
    }

    public function test_bawaannya_bahasa_indonesia(): void
    {
        $this->get('/')->assertOk()->assertSee('<html lang="id">', false)->assertSee('Jadwal dan tempat')->assertSee('10/02/2027')
            ->assertDontSee('This is a translation.');
        $this->get($this->url())->assertOk()->assertSee('<html lang="id">', false)->assertSee('Ajukan reimburse poster');
    }

    public function test_pilihan_disimpan_di_cookie_dan_alamatnya_dibersihkan(): void
    {
        foreach (['/', $this->url()] as $url) {
            $this->get("{$url}?bahasa=en")->assertRedirect($url)->assertCookie('bahasa', 'en');
        }

        $this->get($this->url().'?bahasa=en')->assertHeader('Referrer-Policy', 'no-referrer')->assertHeader('Cache-Control', 'no-store, private');

        $this->withCookie('bahasa', 'en');
        $this->get('/')->assertOk()->assertSee('<html lang="en">', false)->assertSee('Schedule and place');
        $this->get($this->url())->assertOk()->assertSee('<html lang="en">', false)->assertSee('Request a poster reimbursement')
            ->assertSee($this->url().'?bahasa=id', false);

        $this->get($this->url().'?bahasa=id')->assertRedirect($this->url())->assertCookie('bahasa', 'id');
        $this->withCookie('bahasa', 'id')->get($this->url())->assertSee('Ajukan reimburse poster');
    }

    public function test_bahasa_yang_tidak_dikenal_diabaikan(): void
    {
        $this->get('/?bahasa=fr')->assertOk()->assertCookieMissing('bahasa')->assertSee('<html lang="id">', false);
        $this->get('/?bahasa[]=en')->assertOk()->assertSee('<html lang="id">', false);
        $this->withCookie('bahasa', '../en')->get('/')->assertOk()->assertSee('<html lang="id">', false);
        $this->get('/k/salah?bahasa=en')->assertNotFound()->assertSee('Page not found.');
    }

    public function test_panel_panitia_tetap_berbahasa_indonesia(): void
    {
        $submission = Submission::factory()->for($this->group)->create();

        $this->withCookie('bahasa', 'en')->actingAs(User::factory()->create())
            ->get("/panitia/pengajuan/{$submission->id}")->assertOk()
            ->assertSee('<html lang="id">', false)->assertSee('Diajukan')->assertDontSee('Submitted');
    }

    public function test_tanggal_dan_aturan_di_versi_inggris(): void
    {
        $this->withCookie('bahasa', 'en')->get('/')
            ->assertSee('10 Feb 2027')->assertDontSee('10/02/2027')
            ->assertSee('<strong>Rp75.000</strong>', false)
            ->assertSee('This is a translation. If there is any difference, the Indonesian version applies.');
        $this->get($this->url())->assertSee('the Indonesian version applies.');
    }

    public function test_pesan_whatsapp_ke_panitia_tetap_berbahasa_indonesia(): void
    {
        foreach (['/', $this->url()] as $url) {
            $html = $this->withCookie('bahasa', 'en')->get($url)->assertSee('Chat with the committee on WhatsApp')->getContent();
            preg_match('#https://wa\.me/[^"]+#', $html, $link);
            $this->assertStringContainsString('Halo panitia, saya', rawurldecode($link[0]));
            $this->assertStringNotContainsString('class A', rawurldecode($link[0]));
        }
    }

    public function test_pesan_dari_server_ikut_bahasa_pilihan(): void
    {
        $this->withCookie('bahasa', 'en');

        $this->post($this->url(), [])->assertSessionHasErrors([
            'nota' => 'The receipt photo is required.',
            'metode' => 'The way to receive the money is required.',
            'setuju_aturan' => 'You must accept the reimbursement rules.',
        ]);
        $this->withSession(['_old_input' => ['bank' => 'BCA']])->get($this->url())->assertSee('data-belum-terkirim', false);

        $this->post($this->url(), $this->form(['tanggal_cetak' => '2027-02-04', 'whatsapp' => '123']))->assertSessionHasErrors([
            'tanggal_cetak' => 'The printing date cannot be after today.',
            'whatsapp' => 'The WhatsApp number format is not valid.',
        ]);

        $this->post($this->url(), $this->form())->assertSessionHas('success', 'Request sent. Keep this link to follow its status.');
        $this->post($this->url(), $this->form())->assertSessionHas('error', 'This group has already sent a request.');
        $this->put($this->url(), $this->form())
            ->assertSessionHas('error', 'This cannot be done because the status of request RB-001 is now: Submitted.');
        $this->post($this->url().'/sanggahan', ['sanggahan' => 'Hello'])
            ->assertSessionHas('error', 'You can send a dispute after the request is approved, rejected, or paid.');

        // Yang tersimpan tidak bergantung pada bahasa.
        $submission = Submission::sole();
        $this->assertSame('diajukan', $submission->getRawOriginal('status'));
        $this->assertSame(85000, $submission->nominal_nota);
        $this->assertSame('submit_claim', $submission->activityLogs()->sole()->aksi);
    }

    /** @return array<string, array{string}> */
    public static function states(): array
    {
        return collect([
            'formulir', 'formulir transfer', 'pengajuan ditutup', 'tanpa perwakilan', 'diajukan', 'perlu revisi', 'ditolak', 'disetujui tunai',
            'disetujui transfer', 'lewat batas', 'dianggap tidak diminta', 'dibayar tunai', 'dibayar transfer', 'hanya baca', 'ditutup',
        ])->mapWithKeys(fn (string $state): array => [$state => [$state]])->all();
    }

    #[DataProvider('states')]
    public function test_semua_keadaan_halaman_kelompok_tampil_dalam_bahasa_inggris(string $state): void
    {
        $semester = Semester::current();
        $data = ['group_id' => $this->group->id, 'judul_poster' => 'Solar', 'percetakan' => 'Print Co', 'catatan' => 'Blurry'];
        $factory = Submission::factory()->state($data);

        match ($state) {
            'formulir' => null,
            'formulir transfer' => $semester->update(['metode_bayar' => PaymentMethodOption::Transfer, 'plafon' => 0]),
            'pengajuan ditutup' => $semester->update(['batas_pengajuan' => '2027-02-01']),
            'tanpa perwakilan' => $this->group->update(['perwakilan_nama' => null]),
            'diajukan' => $factory->create(),
            'perlu revisi' => $factory->perluRevisi()->state($data)->create(),
            'ditolak' => Dispute::factory()->for($factory->ditolak()->state($data)->create())->create(['isi' => 'Why?', 'balasan' => 'Read it', 'dijawab_pada' => now()]),
            'disetujui transfer' => $factory->disetujui()->denganRekening()->create(['biaya_tidak_diganti' => 5000]),
            'dibayar tunai' => Payment::factory()->for($factory->sudahDiambil()->create())->create(['pengambil_nama' => 'Ani', 'is_pengganti' => true]),
            'dibayar transfer' => Payment::factory()->transfer()->for($factory->sudahDitransfer()->create())->create(),
            default => $factory->disetujui()->create(),
        };

        match ($state) {
            'lewat batas' => $this->travelTo('2027-02-20 09:00:00'),
            'dianggap tidak diminta' => $this->travelTo('2027-03-20 09:00:00'),
            'hanya baca' => $semester->forceFill(['berakhir_pada' => '2027-01-20'])->save(),
            'ditutup' => $this->closeSemester($semester),
            default => null,
        };

        $response = $this->withCookie('bahasa', 'en')->get($this->url())->assertStatus($state === 'ditutup' ? 410 : 200);
        $body = preg_replace('#<head>.*?</head>#s', '', $response->getContent());
        $attributes = preg_match_all('/(?:placeholder|aria-label|data-peringatan|data-pesan-maks)="([^"]*)"/', $body, $found) ? implode("\n", $found[1]) : '';
        $text = str_replace(['SUDAH DIREIMBURSE', 'Bahasa Indonesia', config('app.name')], '', strip_tags($body)."\n{$attributes}");

        $this->assertSame(0, preg_match_all(self::INDONESIAN, $text, $left), 'Belum diterjemahkan: '.implode(', ', $left[0]));
        $this->assertDoesNotMatchRegularExpression('#\d{2}/\d{2}/\d{4}#', $text);
        $this->assertDoesNotMatchRegularExpression('/:(nominal|tanggal|nomor|kontak|tempat|nama|hari|tahun|berkas|status)\b/', $text);
    }

    public function test_setiap_teks_punya_terjemahan_dengan_isian_yang_sama(): void
    {
        $translations = File::json(lang_path('en.json'));
        $files = [
            resource_path('views/beranda.blade.php'),
            ...glob(resource_path('views/kelompok/*.blade.php')),
            ...glob(resource_path('views/components/*.blade.php')),
            ...glob(resource_path('views/components/layouts/*.blade.php')),
            ...glob(app_path('{Actions,Enums,Http/Controllers}/*.php'), GLOB_BRACE),
        ];
        $used = [];

        foreach ($files as $file) {
            preg_match_all("/__\('([^']+)'/", File::get($file), $found);
            array_push($used, ...$found[1]);
        }

        // Dipakai lewat variabel: label metode bayar dan nama berkas di ClaimAction.
        $used = array_unique([...$used, 'Tunai', 'Transfer', 'Foto nota', 'Foto poster']);

        $this->assertGreaterThan(100, count($used));
        $this->assertSame([], array_values(array_diff($used, array_keys($translations))), 'Belum ada di lang/en.json');
        $this->assertSame([], array_values(array_diff(array_keys($translations), $used)), 'Tidak dipakai lagi');

        foreach ($translations as $source => $translation) {
            $this->assertSame($this->placeholders($source), $this->placeholders($translation), $source);
        }
    }

    /** @return list<string> */
    private function placeholders(string $text): array
    {
        preg_match_all('/:[a-z]+/', $text, $found);

        return collect($found[0])->sort()->values()->all();
    }

    private function closeSemester(Semester $semester): void
    {
        $semester->forceFill(['berakhir_pada' => '2026-12-01'])->save();
        Semester::factory()->create(['kode' => 20271, 'awalan_bukti' => 'RB-20271-', 'kontak' => '081200000000']);
    }

    private function group(): Group
    {
        return Group::factory()->create([
            'nama' => 'Team 1', 'mata_kuliah' => 'Database', 'kelas' => 'A', 'perwakilan_nama' => 'Ani Lestari', 'perwakilan_nim' => '0077123',
        ]);
    }

    private function url(): string
    {
        return "/k/{$this->group->token}";
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function form(array $changes = []): array
    {
        return [
            'judul_poster' => 'Solar', 'whatsapp' => '081234567890', 'tanggal_cetak' => '2027-02-01', 'percetakan' => 'Print Co',
            'nominal_nota' => '85000', 'metode' => 'tunai', 'setuju_aturan' => '1',
            'nota' => UploadedFile::fake()->image('nota.jpg'), 'poster' => UploadedFile::fake()->image('poster.png'),
            ...$changes,
        ];
    }
}
