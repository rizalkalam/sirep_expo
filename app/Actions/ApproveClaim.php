<?php

namespace App\Actions;

use App\Enums\SubmissionStatus;
use App\Exceptions\ActionNotAllowed;
use App\Models\Setting;
use App\Models\Submission;
use App\Models\User;
use App\Support\Reimbursement;
use Illuminate\Support\Facades\DB;

class ApproveClaim extends ClaimAction
{
    public function handle(Submission $submission, User $user, int $biayaTidakDiganti): Submission
    {
        $this->authorize($user, 'review', $submission);

        if ($biayaTidakDiganti < 0) {
            throw new ActionNotAllowed('Biaya tidak diganti tidak boleh negatif.');
        }

        Setting::current();

        return DB::transaction(function () use ($submission, $user, $biayaTidakDiganti): Submission {
            // Plafon dikunci supaya tidak berubah di tengah persetujuan.
            $plafon = Setting::locked()->plafon;

            return $this->onLocked($submission, [SubmissionStatus::Diajukan], function (Submission $submission) use ($user, $biayaTidakDiganti, $plafon): void {
                $nominal = Reimbursement::approvedAmount($submission->nominal_nota, $biayaTidakDiganti, $plafon);

                if ($nominal <= 0) {
                    throw new ActionNotAllowed('Nominal yang disetujui harus lebih dari 0.');
                }

                $submission->biaya_tidak_diganti = $biayaTidakDiganti;
                $submission->nominal_disetujui = $nominal;
                $submission->approved_by = $user->id;
                $submission->approved_at = now();
                $submission->catatan = null;

                $this->moveTo($submission, SubmissionStatus::Disetujui, $user, data: [
                    'nominal_nota' => $submission->nominal_nota,
                    'biaya_tidak_diganti' => $biayaTidakDiganti,
                    'maksimal_diganti' => $plafon,
                    'nominal_disetujui' => $nominal,
                ]);
            });
        }, attempts: 3);
    }
}
