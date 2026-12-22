<?php

namespace Tests\Feature\Actions;

use App\Actions\ApproveClaim;
use App\Actions\CancelApproval;
use App\Actions\ResubmitClaim;
use App\Actions\SubmitClaim;
use App\Enums\PaymentMethodOption;
use App\Enums\SubmissionStatus;
use App\Enums\UserRole;
use App\Exceptions\ActionNotAllowed;
use App\Models\Group;
use App\Models\Setting;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClaimTest extends TestCase
{
    use RefreshDatabase;

    private User $verifikator;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::disk('local')->put('nota/a.jpg', 'isi nota');
        Storage::disk('local')->put('nota/b.jpg', 'nota baru');
        Storage::disk('local')->put('poster/a.jpg', 'isi poster');
        Setting::factory()->create();
        $this->verifikator = User::factory()->role(UserRole::Verifikator)->create();
    }

    public function test_pengajuan_baru_tersimpan_dengan_nomor_bukti_urut(): void
    {
        $first = $this->submit();
        $second = $this->submit();

        $this->assertSame(['RB-001', 'RB-002'], [$first->no_bukti, $second->no_bukti]);
        $this->assertSame(SubmissionStatus::Diajukan, $first->fresh()->status);
        $this->assertSame(hash('sha256', 'isi nota'), $first->nota_hash);
        $this->assertNotNull($first->setuju_aturan_pada);

        $log = $first->activityLogs()->sole();
        $this->assertNull($log->user_id);
        $this->assertNull($log->status_lama);
        $this->assertSame(SubmissionStatus::Diajukan, $log->status_baru);
    }

    public function test_nomor_bukti_melanjutkan_setelah_seribu(): void
    {
        Submission::factory()->create(['no_bukti' => 'RB-999']);
        Submission::factory()->create(['no_bukti' => 'RB-1000']);

        $this->assertSame('RB-1001', $this->submit()->no_bukti);
    }

    public function test_pengajuan_kedua_ditolak(): void
    {
        $group = Group::factory()->create();
        $this->submit($group);

        $this->assertRejected(fn () => $this->submit($group));
        $this->assertDatabaseCount('submissions', 1);
    }

    public function test_batas_pengajuan_berlaku_sampai_akhir_hari(): void
    {
        Setting::current()->update(['batas_pengajuan' => '2027-01-15']);

        $this->travelTo('2027-01-15 23:59:59');
        $this->submit();

        $this->travelTo('2027-01-16 00:00:00');
        $this->assertRejected(fn () => $this->submit());
    }

    public function test_aturan_harus_disetujui_dan_nominal_harus_positif(): void
    {
        $this->assertRejected(fn () => $this->submit(data: ['setuju_aturan' => false]));
        $this->assertRejected(fn () => $this->submit(data: ['nominal_nota' => 0]));
        $this->assertDatabaseCount('submissions', 0);
    }

    public function test_data_rekening_mengikuti_metode_bayar(): void
    {
        $rekening = ['bank' => 'BCA', 'no_rekening' => '0012', 'pemilik_rekening' => 'Budi'];

        // Keduanya: boleh kosong atau lengkap, tidak boleh sebagian.
        $this->assertNull($this->submit()->no_rekening);
        $this->assertSame('0012', $this->submit(data: $rekening)->no_rekening);
        $this->assertRejected(fn () => $this->submit(data: ['bank' => 'BCA']));

        Setting::current()->update(['metode_bayar' => PaymentMethodOption::Transfer]);
        $this->assertRejected(fn () => $this->submit());

        Setting::current()->update(['metode_bayar' => PaymentMethodOption::Tunai]);
        $this->assertNull($this->submit(data: $rekening)->no_rekening);
    }

    public function test_pengajuan_tidak_bisa_menyelipkan_status_atau_nominal(): void
    {
        $submission = $this->submit(data: ['status' => 'disetujui', 'nominal_disetujui' => 999999])->fresh();

        $this->assertSame(SubmissionStatus::Diajukan, $submission->status);
        $this->assertNull($submission->nominal_disetujui);
    }

    public function test_kirim_ulang_boleh_lewat_batas_dan_foto_lama_dipertahankan(): void
    {
        $submission = $this->submit();
        $submission->forceFill(['status' => SubmissionStatus::PerluRevisi, 'catatan' => 'Buram'])->save();
        $this->travelTo(now()->addYear());

        $result = app(ResubmitClaim::class)->handle($submission, ['judul_poster' => 'Baru'] + $this->data());

        $this->assertSame('Baru', $result->fresh()->judul_poster);
        $this->assertSame('nota/a.jpg', $result->nota_path);
        $this->assertNull($result->catatan);
        $this->assertSame('RB-001', $result->no_bukti);
    }

    public function test_kirim_ulang_dengan_nota_baru_memperbarui_hash_dan_mencatat_file_lama(): void
    {
        $submission = $this->submit();
        $submission->forceFill(['status' => SubmissionStatus::PerluRevisi])->save();

        $result = app(ResubmitClaim::class)->handle($submission, $this->data(), 'nota/b.jpg');

        $this->assertSame(hash('sha256', 'nota baru'), $result->nota_hash);
        $this->assertSame('nota/a.jpg', $result->activityLogs()->latest('id')->first()->data['nota_path_lama']);
        Storage::disk('local')->assertExists('nota/a.jpg');
    }

    public function test_persetujuan_menghitung_dan_menyimpan_nominal(): void
    {
        $submission = Submission::factory()->create(['nominal_nota' => 85000]);

        $result = app(ApproveClaim::class)->handle($submission, $this->verifikator, 15000)->fresh();

        $this->assertSame(70000, $result->nominal_disetujui);
        $this->assertSame(15000, $result->biaya_tidak_diganti);
        $this->assertSame($this->verifikator->id, $result->approved_by);
        $this->assertNotNull($result->approved_at);
    }

    public function test_hasil_nol_atau_biaya_negatif_tidak_bisa_disetujui(): void
    {
        $submission = Submission::factory()->create(['nominal_nota' => 85000]);

        $this->assertRejected(fn () => app(ApproveClaim::class)->handle($submission, $this->verifikator, 85000));
        $this->assertRejected(fn () => app(ApproveClaim::class)->handle($submission, $this->verifikator, -1));
        $this->assertSame(SubmissionStatus::Diajukan, $submission->fresh()->status);
    }

    public function test_pembatalan_persetujuan_mengosongkan_nominal(): void
    {
        $submission = Submission::factory()->disetujui()->create();

        $result = app(CancelApproval::class)->handle($submission, $this->verifikator, 'Salah hitung')->fresh();

        $this->assertNull($result->nominal_disetujui);
        $this->assertNull($result->approved_by);
        $this->assertNull($result->approved_at);
        $this->assertSame('Salah hitung', $result->catatan);
    }

    public function test_persetujuan_tidak_bisa_dibatalkan_saat_sedang_dibayar(): void
    {
        $submission = Submission::factory()->disetujui()->create([
            'processing_by' => User::factory()->role(UserRole::Bendahara),
            'processing_at' => now(),
        ]);

        $this->assertRejected(fn () => app(CancelApproval::class)->handle($submission, $this->verifikator, 'x'));

        $this->travel(15)->minutes();
        $result = app(CancelApproval::class)->handle($submission, $this->verifikator, 'x')->fresh();
        $this->assertNull($result->processing_by);
    }

    /** @return array<string, mixed> */
    private function data(): array
    {
        return [
            'judul_poster' => 'Poster',
            'perwakilan_nama' => 'Budi',
            'perwakilan_nim' => '0123',
            'whatsapp' => '081200000000',
            'tanggal_cetak' => '2026-12-20',
            'percetakan' => 'Cetak Jaya',
            'nominal_nota' => 85000,
            'setuju_aturan' => true,
        ];
    }

    private function submit(?Group $group = null, array $data = []): Submission
    {
        return app(SubmitClaim::class)->handle(
            $group ?? Group::factory()->create(),
            $data + $this->data(),
            'nota/a.jpg',
            'poster/a.jpg',
        );
    }

    private function assertRejected(callable $callback): void
    {
        try {
            $callback();
        } catch (ActionNotAllowed $e) {
            $this->assertNotSame('', $e->getMessage());

            return;
        }
        $this->fail('Seharusnya ditolak.');
    }
}
