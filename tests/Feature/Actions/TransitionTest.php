<?php

namespace Tests\Feature\Actions;

use App\Actions\ApproveClaim;
use App\Actions\CancelApproval;
use App\Actions\RecordPayment;
use App\Actions\RejectClaim;
use App\Actions\ReleasePayment;
use App\Actions\ReopenRejectedClaim;
use App\Actions\RequestRevision;
use App\Actions\ResubmitClaim;
use App\Actions\StartPayment;
use App\Actions\VoidPayment;
use App\Enums\PaymentMethod;
use App\Enums\SubmissionStatus as S;
use App\Enums\UserRole as R;
use App\Exceptions\ActionNotAllowed;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\Submission;
use App\Models\User;
use App\Support\PaymentDetails;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Tabel perpindahan status dan tabel peran di PANDUAN.md, diuji untuk semua kombinasi. */
class TransitionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::disk('local')->put('bukti/ttd.jpg', 'x');
        Setting::factory()->create();
    }

    /** @return array<string, array{string, list<S>, list<S>, list<R>|null}> aksi, status awal yang sah, status akhir, peran */
    public static function actions(): array
    {
        $review = [R::Admin, R::Verifikator];
        $pay = [R::Admin, R::Bendahara];

        return [
            'resubmit' => ['resubmit', [S::PerluRevisi], [S::Diajukan], null],
            'revision' => ['revision', [S::Diajukan], [S::PerluRevisi], $review],
            'reject' => ['reject', [S::Diajukan], [S::Ditolak], $review],
            'approve' => ['approve', [S::Diajukan], [S::Disetujui], $review],
            'cancel' => ['cancel', [S::Disetujui], [S::PerluRevisi], $review],
            'reopen' => ['reopen', [S::Ditolak], [S::PerluRevisi], $review],
            'start' => ['start', [S::Disetujui], [S::Disetujui], $pay],
            'release' => ['release', [S::Disetujui], [S::Disetujui], $pay],
            'cash' => ['cash', [S::Disetujui], [S::SudahDiambil], $pay],
            'transfer' => ['transfer', [S::Disetujui], [S::SudahDitransfer], $pay],
            'void' => ['void', [S::SudahDiambil, S::SudahDitransfer], [S::Disetujui, S::Disetujui], [R::Admin]],
        ];
    }

    #[DataProvider('actions')]
    public function test_hanya_status_awal_yang_sah_diterima(string $action, array $from, array $to, ?array $roles): void
    {
        $admin = User::factory()->role(R::Admin)->create();

        foreach (S::cases() as $status) {
            $submission = $this->submissionIn($status, $action, $admin);
            $logs = $submission->activityLogs()->count();
            $index = array_search($status, $from, true);

            try {
                $this->perform($action, $submission, $admin);
                $this->assertNotFalse($index, "{$action} dari {$status->value} seharusnya ditolak.");
                $this->assertSame($to[$index], $submission->fresh()->status);

                $log = $submission->activityLogs()->latest('id')->first();
                $this->assertSame($logs + 1, $submission->activityLogs()->count());
                $this->assertSame([$status, $to[$index]], [$log->status_lama, $log->status_baru]);
                $this->assertSame($action === 'resubmit' ? null : $admin->id, $log->user_id);
            } catch (ActionNotAllowed) {
                $this->assertFalse($index, "{$action} dari {$status->value} seharusnya diterima.");
                $this->assertSame($status, $submission->fresh()->status);
                $this->assertSame($logs, $submission->activityLogs()->count());
            }
        }
    }

    #[DataProvider('actions')]
    public function test_hanya_peran_yang_diizinkan(string $action, array $from, array $to, ?array $roles): void
    {
        if ($roles === null) {
            $this->expectNotToPerformAssertions();

            return;
        }

        foreach (R::cases() as $role) {
            foreach ([true, false] as $active) {
                $user = User::factory()->role($role)->create(['is_active' => $active]);
                $submission = $this->submissionIn($from[0], $action, $user);
                $allowed = $active && in_array($role, $roles, true);

                try {
                    $this->perform($action, $submission, $user);
                    $this->assertTrue($allowed, "{$role->value} seharusnya tidak boleh {$action}.");
                } catch (AuthorizationException) {
                    $this->assertFalse($allowed, "{$role->value} seharusnya boleh {$action}.");
                    $this->assertSame($from[0], $submission->fresh()->status);
                }
            }
        }
    }

    #[DataProvider('reasonActions')]
    public function test_alasan_wajib_diisi(string $action, S $from): void
    {
        $admin = User::factory()->role(R::Admin)->create();
        $submission = $this->submissionIn($from, $action, $admin);

        $this->expectException(ActionNotAllowed::class);
        $this->perform($action, $submission, $admin, '   ');
    }

    /** @return array<string, array{string, S}> */
    public static function reasonActions(): array
    {
        return [
            'revision' => ['revision', S::Diajukan],
            'reject' => ['reject', S::Diajukan],
            'cancel' => ['cancel', S::Disetujui],
            'reopen' => ['reopen', S::Ditolak],
            'void' => ['void', S::SudahDiambil],
        ];
    }

    private function submissionIn(S $status, string $action, User $user): Submission
    {
        $factory = Submission::factory()->denganRekening();
        $submission = match ($status) {
            S::Diajukan => $factory,
            S::PerluRevisi => $factory->perluRevisi(),
            S::Ditolak => $factory->ditolak(),
            S::Disetujui => $factory->disetujui(),
            S::SudahDiambil => $factory->sudahDiambil(),
            S::SudahDitransfer => $factory->sudahDitransfer(),
        };
        $submission = $submission->create(in_array($action, ['release', 'cash', 'transfer'], true)
            ? ['processing_by' => $user->id, 'processing_at' => now()]
            : []);

        if ($status === S::SudahDiambil) {
            Payment::factory()->create(['submission_id' => $submission->id]);
        } elseif ($status === S::SudahDitransfer) {
            Payment::factory()->transfer()->create(['submission_id' => $submission->id]);
        }

        return $submission;
    }

    private function perform(string $action, Submission $submission, User $user, string $reason = 'Alasan'): void
    {
        match ($action) {
            'resubmit' => app(ResubmitClaim::class)->handle($submission, ['judul_poster' => 'Judul baru', 'nominal_nota' => 80000]),
            'revision' => app(RequestRevision::class)->handle($submission, $user, $reason),
            'reject' => app(RejectClaim::class)->handle($submission, $user, $reason),
            'approve' => app(ApproveClaim::class)->handle($submission, $user, 0),
            'cancel' => app(CancelApproval::class)->handle($submission, $user, $reason),
            'reopen' => app(ReopenRejectedClaim::class)->handle($submission, $user, $reason),
            'start' => app(StartPayment::class)->handle($submission, $user),
            'release' => app(ReleasePayment::class)->handle($submission, $user),
            'cash' => app(RecordPayment::class)->handle($submission, $user, new PaymentDetails(
                PaymentMethod::Tunai, 'bukti/ttd.jpg', 'Budi', '0123',
            )),
            'transfer' => app(RecordPayment::class)->handle($submission, $user, new PaymentDetails(
                PaymentMethod::Transfer, 'bukti/ttd.jpg',
            )),
            'void' => app(VoidPayment::class)->handle($submission, $user, $reason),
        };
    }
}
