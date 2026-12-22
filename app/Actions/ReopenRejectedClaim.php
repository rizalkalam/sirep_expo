<?php

namespace App\Actions;

use App\Enums\SubmissionStatus;
use App\Models\Submission;
use App\Models\User;

/** Dipakai saat sanggahan kelompok diterima. */
class ReopenRejectedClaim extends ClaimAction
{
    public function handle(Submission $submission, User $user, string $reason): Submission
    {
        $this->authorize($user, 'review', $submission);
        $reason = $this->requireReason($reason);

        return $this->onLocked($submission, [SubmissionStatus::Ditolak], function (Submission $submission) use ($user, $reason): void {
            $submission->catatan = $reason;
            $this->moveTo($submission, SubmissionStatus::PerluRevisi, $user, $reason);
        });
    }
}
