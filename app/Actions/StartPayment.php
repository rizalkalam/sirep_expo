<?php

namespace App\Actions;

use App\Enums\SubmissionStatus;
use App\Exceptions\ActionNotAllowed;
use App\Models\Submission;
use App\Models\User;

class StartPayment extends ClaimAction
{
    public function handle(Submission $submission, User $user): Submission
    {
        $this->authorize($user, 'pay', $submission);

        return $this->onLocked($submission, [SubmissionStatus::Disetujui], function (Submission $submission) use ($user): void {
            if ($submission->processing_by !== $user->id && $this->isBeingProcessed($submission)) {
                throw new ActionNotAllowed("Pembayaran sedang diproses oleh {$submission->processor->name}.");
            }

            $submission->processing_by = $user->id;
            $submission->processing_at = now();
            $this->moveTo($submission, SubmissionStatus::Disetujui, $user);
        });
    }
}
