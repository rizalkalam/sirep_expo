<?php

namespace App\Actions;

use App\Enums\SubmissionStatus;
use App\Exceptions\ActionNotAllowed;
use App\Models\Submission;
use App\Models\User;

class ReleasePayment extends ClaimAction
{
    public function handle(Submission $submission, User $user): Submission
    {
        $this->authorize($user, 'pay', $submission);

        return $this->onLocked($submission, [SubmissionStatus::Disetujui], function (Submission $submission) use ($user): void {
            if ($submission->processing_by !== $user->id) {
                throw new ActionNotAllowed('Proses bayar ini bukan milik Anda.');
            }

            $this->clearProcessing($submission);
            $this->moveTo($submission, SubmissionStatus::Disetujui, $user);
        });
    }
}
