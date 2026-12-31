<?php

namespace Tests\Feature;

use App\Actions\AnswerDispute;
use App\Actions\SubmitDispute;
use App\Enums\SubmissionStatus;
use App\Enums\UserRole;
use App\Exceptions\ActionNotAllowed;
use App\Models\Dispute;
use App\Models\Payment;
use App\Models\Semester;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DisputeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Semester::factory()->create();
    }

    public function test_sanggahan_hanya_setelah_ada_keputusan(): void
    {
        $decided = [SubmissionStatus::Ditolak, SubmissionStatus::Disetujui, SubmissionStatus::SudahDiambil, SubmissionStatus::SudahDitransfer];

        foreach (SubmissionStatus::cases() as $status) {
            $submission = $this->submissionIn($status);
            $allowed = in_array($status, $decided, true);

            $page = $this->get($this->url($submission))->assertOk();
            $allowed ? $page->assertSee('name="sanggahan"', false) : $page->assertDontSee('name="sanggahan"', false);

            $this->post($this->url($submission).'/sanggahan', ['sanggahan' => 'Nominalnya kurang.'])
                ->assertRedirect($this->url($submission))
                ->assertSessionHas($allowed ? 'success' : 'error');

            $this->assertSame($allowed ? 1 : 0, $submission->disputes()->count(), $status->value);
            $this->assertSame($status, $submission->fresh()->status);
        }
    }

    public function test_sanggahan_ditutup_setelah_akhir_hari_batas(): void
    {
        $submission = $this->submissionIn(SubmissionStatus::Ditolak);
        Semester::current()->update(['batas_sanggahan' => '2027-01-15']);

        $this->travelTo('2027-01-16 00:00:01');
        $this->get($this->url($submission))->assertSee('Batas sanggahan sudah lewat')->assertDontSee('name="sanggahan"', false);
        $this->post($this->url($submission).'/sanggahan', ['sanggahan' => 'Terlambat'])->assertSessionHas('error');
        $this->assertDatabaseCount('disputes', 0);

        $this->travelTo('2027-01-15 23:59:00');
        $this->post($this->url($submission).'/sanggahan', ['sanggahan' => 'Tepat waktu'])->assertSessionHas('success');
        $this->assertDatabaseCount('disputes', 1);
    }

    public function test_satu_sanggahan_menunggu_jawaban_dalam_satu_waktu(): void
    {
        $submission = $this->submissionIn(SubmissionStatus::Ditolak);
        $url = $this->url($submission).'/sanggahan';

        $this->post($url, ['sanggahan' => 'Pertama'])->assertSessionHas('success');
        $this->post($url, ['sanggahan' => 'Kedua'])->assertSessionHas('error');
        $this->assertSame(1, $submission->disputes()->count());

        app(AnswerDispute::class)->handle(Dispute::sole(), User::factory()->create(), 'Sudah kami periksa.');
        $this->post($url, ['sanggahan' => 'Kedua'])->assertSessionHas('success');
        $this->assertSame(2, $submission->disputes()->count());
    }

    public function test_isi_sanggahan_wajib_dan_dibatasi(): void
    {
        $submission = $this->submissionIn(SubmissionStatus::Ditolak);

        foreach (['', '   ', str_repeat('a', 2001)] as $text) {
            // Alamat sebelumnya sengaja dibuat lain, sama seperti pada formulir pengajuan.
            $this->from('/')->post($this->url($submission).'/sanggahan', ['sanggahan' => $text])
                ->assertRedirect($this->url($submission))->assertSessionHasErrors('sanggahan');
        }

        $this->assertDatabaseCount('disputes', 0);
        $this->get($this->url($submission))->assertDontSee('Foto perlu dipilih lagi');
        $this->post('/k/salah/sanggahan', ['sanggahan' => 'x'])->assertNotFound();
    }

    public function test_panitia_menjawab_dan_kelompok_melihat_balasan(): void
    {
        $submission = $this->submissionIn(SubmissionStatus::Ditolak);
        $dispute = app(SubmitDispute::class)->handle($submission, 'Nota kami <b>asli</b>.');
        $panitia = User::factory()->role(UserRole::Panitia)->create(['name' => 'Sari Panitia']);

        $this->actingAs($panitia);
        $this->get('/panitia')->assertSee('Sanggahan belum dijawab');
        $this->get('/panitia/sanggahan')->assertOk()->assertSee($submission->no_bukti)->assertSee('Nota kami <b>asli</b>.');
        $this->get("/panitia/pengajuan/{$submission->id}")->assertSee('Nota kami <b>asli</b>.')->assertSee('name="balasan"', false);

        $reply = "/panitia/pengajuan/{$submission->id}/sanggahan/{$dispute->id}";
        $this->post($reply, ['balasan' => ' '])->assertSessionHasErrors('balasan');
        $this->post($reply, ['balasan' => 'Silakan bawa nota asli.'])->assertSessionHas('success');

        $dispute->refresh();
        $this->assertSame(['Silakan bawa nota asli.', $panitia->id], [$dispute->balasan, $dispute->dijawab_oleh]);
        $this->assertNotNull($dispute->dijawab_pada);
        $this->assertSame(SubmissionStatus::Ditolak, $submission->fresh()->status);

        // Jawaban pertama tidak bisa ditimpa panitia lain.
        $this->post($reply, ['balasan' => 'Jawaban lain'])->assertSessionHas('error');
        $this->assertSame('Silakan bawa nota asli.', $dispute->fresh()->balasan);

        $this->get('/panitia/sanggahan')->assertDontSee($submission->no_bukti);
        $this->get('/panitia/sanggahan?status=dijawab')->assertSee($submission->no_bukti);

        // Nama panitia tidak ditampilkan ke kelompok.
        $this->get($this->url($submission))->assertSee('Silakan bawa nota asli.')->assertDontSee('Sari Panitia');

        $this->assertSame(
            [['submit_dispute', null], ['answer_dispute', $panitia->id]],
            $submission->activityLogs()->orderBy('id')->get()->map(fn ($log) => [$log->aksi, $log->user_id])->all(),
        );
    }

    public function test_hak_menjawab_dijaga_di_server(): void
    {
        $submission = $this->submissionIn(SubmissionStatus::Ditolak);
        $dispute = Dispute::factory()->create(['submission_id' => $submission->id]);
        $other = $this->submissionIn(SubmissionStatus::Ditolak);

        $this->get('/panitia/sanggahan')->assertRedirect('/panitia/login');
        $this->post("/panitia/pengajuan/{$submission->id}/sanggahan/{$dispute->id}", ['balasan' => 'x'])->assertRedirect('/panitia/login');

        // Sanggahan hanya bisa dijawab lewat pengajuannya sendiri.
        $this->actingAs(User::factory()->create())
            ->post("/panitia/pengajuan/{$other->id}/sanggahan/{$dispute->id}", ['balasan' => 'x'])->assertNotFound();
        $this->assertNull($dispute->fresh()->balasan);

        $this->expectException(AuthorizationException::class);
        app(AnswerDispute::class)->handle($dispute, User::factory()->inactive()->create(), 'x');
    }

    public function test_balasan_kosong_ditolak_kelas_aksi(): void
    {
        $this->expectException(ActionNotAllowed::class);
        app(AnswerDispute::class)->handle(Dispute::factory()->create(), User::factory()->create(), '  ');
    }

    private function url(Submission $submission): string
    {
        return "/k/{$submission->group->token}";
    }

    private function submissionIn(SubmissionStatus $status): Submission
    {
        $submission = match ($status) {
            SubmissionStatus::Diajukan => Submission::factory()->create(),
            SubmissionStatus::PerluRevisi => Submission::factory()->perluRevisi()->create(),
            SubmissionStatus::Ditolak => Submission::factory()->ditolak()->create(),
            SubmissionStatus::Disetujui => Submission::factory()->disetujui()->create(),
            SubmissionStatus::SudahDiambil => Payment::factory()->create()->submission,
            SubmissionStatus::SudahDitransfer => Payment::factory()->transfer()->create()->submission,
        };

        return $submission->load('group');
    }
}
