<?php

namespace Tests\Feature;

use App\Enums\SubmissionStatus;
use App\Models\ActivityLog;
use App\Models\CashClosing;
use App\Models\Dispute;
use App\Models\Group;
use App\Models\Payment;
use App\Models\Semester;
use App\Models\Submission;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use LogicException;
use RuntimeException;
use Tests\TestCase;

class DatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengujian_memakai_database_khusus(): void
    {
        $this->assertSame('reimburse_test', DB::connection()->getDatabaseName());
    }

    public function test_satu_kelompok_tidak_bisa_punya_dua_pengajuan(): void
    {
        $group = Group::factory()->create();
        Submission::factory()->for($group)->create();

        try {
            Submission::factory()->for($group)->create();
            $this->fail('Pengajuan kedua seharusnya ditolak.');
        } catch (UniqueConstraintViolationException) {
            $this->assertSame(1, $group->submission()->count());
        }
    }

    public function test_satu_pengajuan_tidak_bisa_punya_dua_pembayaran(): void
    {
        $payment = Payment::factory()->create();

        try {
            Payment::factory()->create(['submission_id' => $payment->submission_id]);
            $this->fail('Pembayaran kedua seharusnya ditolak.');
        } catch (UniqueConstraintViolationException) {
            $this->assertDatabaseCount('payments', 1);
        }
    }

    public function test_nomor_rekening_terenkripsi_dan_nol_di_depan_tetap_ada(): void
    {
        $submission = Submission::factory()->denganRekening()->create(['no_rekening' => '0012345678']);

        $this->assertStringNotContainsString('0012345678', DB::table('submissions')->value('no_rekening'));
        $this->assertSame('0012345678', $submission->fresh()->no_rekening);
        $this->assertArrayNotHasKey('no_rekening', $submission->toArray());
    }

    public function test_status_dan_nominal_disetujui_tidak_bisa_diisi_massal(): void
    {
        $submission = Submission::factory()->create()->fresh();
        $submission->fill(['status' => 'disetujui', 'nominal_disetujui' => 999999]);

        $this->assertSame(SubmissionStatus::Diajukan, $submission->status);
        $this->assertNull($submission->nominal_disetujui);
    }

    public function test_kelompok_yang_sudah_mengajukan_tidak_bisa_dihapus(): void
    {
        $submission = Submission::factory()->create();

        $this->expectException(QueryException::class);
        $submission->group->delete();
    }

    public function test_pengajuan_yang_sudah_dibayar_tidak_bisa_dihapus(): void
    {
        $payment = Payment::factory()->create();

        $this->expectException(QueryException::class);
        $payment->submission->delete();
    }

    public function test_riwayat_tidak_bisa_diubah(): void
    {
        $log = ActivityLog::factory()->create();

        $this->expectException(LogicException::class);
        $log->update(['alasan' => 'diganti']);
    }

    public function test_riwayat_tidak_bisa_dihapus(): void
    {
        $log = ActivityLog::factory()->create();

        $this->expectException(LogicException::class);
        $log->delete();
    }

    public function test_hanya_ada_satu_semester_aktif(): void
    {
        Semester::current()->update(['plafon' => 75000]);

        $this->assertSame(75000, Semester::current()->plafon);
        $this->assertDatabaseCount('semesters', 1);

        $this->expectException(UniqueConstraintViolationException::class);
        Semester::factory()->create();
    }

    public function test_relasi_dan_factory(): void
    {
        $payment = Payment::factory()->transfer()->create();
        $dispute = Dispute::factory()->create();
        $closing = CashClosing::factory()->create();

        $this->assertTrue($payment->submission->payment->is($payment));
        $this->assertSame($payment->submission->nominal_disetujui, $payment->nominal);
        $this->assertInstanceOf(User::class, $payment->payer);
        $this->assertInstanceOf(User::class, $payment->submission->approver);
        $this->assertTrue($dispute->submission->disputes->first()->is($dispute));
        $this->assertInstanceOf(User::class, $closing->closer);
    }

    public function test_seeder_membuat_data_contoh(): void
    {
        Storage::fake('local');
        $this->seed();

        $this->assertEqualsCanonicalizing(['admin', 'panitia', 'panitia'], User::all()->map(fn (User $user) => $user->role->value)->all());
        $this->assertSame(75000, Semester::current()->plafon);
        $this->assertSame(6, Group::count());
        $this->assertEqualsCanonicalizing(SubmissionStatus::cases(), Submission::all()->pluck('status')->all());
        $this->assertDatabaseCount('payments', 2);

        foreach (Submission::with('activityLogs')->get() as $submission) {
            Storage::disk('local')->assertExists([$submission->nota_path, $submission->poster_path]);
            $this->assertSame($submission->status, $submission->activityLogs->last()->status_baru);
            $this->assertSame(
                in_array($submission->status, [SubmissionStatus::SudahDiambil, SubmissionStatus::SudahDitransfer], true),
                $submission->payment !== null,
            );
        }
    }

    public function test_seeder_menolak_berjalan_di_production(): void
    {
        $this->app['env'] = 'production';

        try {
            (new DemoSeeder)->run();
            $this->fail('Seeder seharusnya menolak.');
        } catch (RuntimeException) {
            $this->assertDatabaseCount('users', 0);
        }
    }
}
