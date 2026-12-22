<?php

namespace App\Actions;

use App\Enums\SubmissionStatus;
use App\Models\Submission;
use App\Models\User;

/** Membatalkan pencatatan yang keliru. File bukti tetap disimpan. */
class VoidPayment extends ClaimAction
{
    public function handle(Submission $submission, User $user, string $reason): Submission
    {
        $this->authorize($user, 'voidPayment', $submission);
        $reason = $this->requireReason($reason);
        $paid = [SubmissionStatus::SudahDiambil, SubmissionStatus::SudahDitransfer];

        return $this->onLocked($submission, $paid, function (Submission $submission) use ($user, $reason): void {
            $payment = $submission->payment()->firstOrFail();
            $copy = $payment->getAttributes();
            $payment->delete();

            $this->moveTo($submission, SubmissionStatus::Disetujui, $user, $reason, ['pembayaran' => $copy]);
        });
    }
}
