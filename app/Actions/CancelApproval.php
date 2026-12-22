<?php

namespace App\Actions;

use App\Enums\SubmissionStatus;
use App\Exceptions\ActionNotAllowed;
use App\Models\Submission;
use App\Models\User;

class CancelApproval extends ClaimAction
{
    public function handle(Submission $submission, User $user, string $reason): Submission
    {
        $this->authorize($user, 'review', $submission);
        $reason = $this->requireReason($reason);

        return $this->onLocked($submission, [SubmissionStatus::Disetujui], function (Submission $submission) use ($user, $reason): void {
            if ($this->isBeingProcessed($submission)) {
                throw new ActionNotAllowed("Pembayaran sedang diproses oleh {$submission->processor->name}.");
            }

            $data = ['nominal_disetujui_lama' => $submission->nominal_disetujui, 'approved_by_lama' => $submission->approved_by];
            $this->clearApproval($submission);
            $this->clearProcessing($submission);
            $submission->catatan = $reason;
            $this->moveTo($submission, SubmissionStatus::PerluRevisi, $user, $reason, $data);
        });
    }
}
