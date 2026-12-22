<?php

namespace Database\Seeders;

use App\Enums\SubmissionStatus;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Group;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/** Data contoh untuk laptop. Semua akun memakai kata sandi "password". */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Data contoh hanya boleh dibuat di lingkungan lokal.');
        }

        $users = [];
        foreach (UserRole::cases() as $role) {
            $users[$role->value] = User::factory()->role($role)->create([
                'name' => $role->getLabel().' Contoh',
                'email' => $role->value.'@contoh.test',
            ]);
        }

        Setting::factory()->create();

        $verifikator = $users['verifikator'];
        $bendahara = $users['bendahara'];

        // Plafon 75.000: nota 85.000 dikurangi 15.000 menghasilkan 70.000.
        $this->submission(1, Submission::factory());
        $this->submission(2, Submission::factory()->perluRevisi(), [[$verifikator, 'request_revision']]);
        $this->submission(3, Submission::factory()->ditolak(), [[$verifikator, 'reject_claim']]);
        $this->submission(4, Submission::factory()->disetujui(70000)->state([
            'biaya_tidak_diganti' => 15000,
            'approved_by' => $verifikator->id,
        ]), [[$verifikator, 'approve_claim']]);

        $tunai = $this->submission(5, Submission::factory()->sudahDiambil()->state(['approved_by' => $verifikator->id]), [
            [$verifikator, 'approve_claim'],
            [$bendahara, 'record_payment'],
        ]);
        Payment::factory()->create([
            'submission_id' => $tunai->id,
            'dibayar_oleh' => $bendahara->id,
            'pengambil_nama' => $tunai->perwakilan_nama,
            'pengambil_nim' => $tunai->perwakilan_nim,
            'bukti_path' => $this->image('tanda-terima-5', 'TANDA TERIMA CONTOH 5'),
        ]);

        $transfer = $this->submission(6, Submission::factory()->sudahDitransfer()->state(['approved_by' => $verifikator->id]), [
            [$verifikator, 'approve_claim'],
            [$bendahara, 'record_payment'],
        ]);
        Payment::factory()->transfer()->create([
            'submission_id' => $transfer->id,
            'dibayar_oleh' => $bendahara->id,
            'bukti_path' => $this->image('transfer-6', 'BUKTI TRANSFER CONTOH 6'),
        ]);
    }

    /**
     * @param  list<array{User, string}>  $steps  pelaku dan aksi setelah pengajuan dikirim
     */
    private function submission(int $number, $factory, array $steps = []): Submission
    {
        $nota = $this->image("nota-{$number}", "NOTA CONTOH {$number}");

        $submission = $factory
            ->for(Group::factory()->state(['nama' => "Kelompok {$number}"]))
            ->create([
                'no_bukti' => sprintf('RB-%03d', $number),
                'nota_path' => $nota,
                'nota_hash' => hash('sha256', Storage::disk('local')->get($nota)),
                'poster_path' => $this->image("poster-{$number}", "POSTER CONTOH {$number}"),
            ]);

        ActivityLog::create([
            'submission_id' => $submission->id,
            'aksi' => 'submit_claim',
            'status_baru' => SubmissionStatus::Diajukan,
        ]);

        $status = SubmissionStatus::Diajukan;
        foreach ($steps as $index => [$user, $action]) {
            $isLast = $index === array_key_last($steps);
            $next = $isLast ? $submission->status : SubmissionStatus::Disetujui;

            ActivityLog::create([
                'submission_id' => $submission->id,
                'user_id' => $user->id,
                'aksi' => $action,
                'status_lama' => $status,
                'status_baru' => $next,
                'alasan' => $submission->catatan,
            ]);
            $status = $next;
        }

        return $submission;
    }

    private function image(string $name, string $text): string
    {
        $image = imagecreatetruecolor(600, 800);
        imagefill($image, 0, 0, imagecolorallocate($image, 238, 243, 252));
        imagestring($image, 5, 180, 390, $text, imagecolorallocate($image, 9, 54, 151));

        ob_start();
        imagepng($image);
        $path = "contoh/{$name}.png";
        Storage::disk('local')->put($path, ob_get_clean());

        return $path;
    }
}
