<?php

namespace App\Actions;

use App\Enums\SubmissionStatus;
use App\Exceptions\ActionNotAllowed;
use App\Models\Setting;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class StartPayment extends ClaimAction
{
    public function handle(Submission $submission, User $user): Submission
    {
        $this->authorize($user, 'pay', $submission);

        return $this->onLocked($submission, [SubmissionStatus::Disetujui], function (Submission $submission) use ($user): void {
            $this->ensureNotApprover($submission, $user);

            if ($submission->processing_by !== $user->id && $this->isBeingProcessed($submission)) {
                throw new ActionNotAllowed("Pembayaran sedang diproses oleh {$submission->processor->name}.");
            }

            if (Setting::current()->isPast('batas_pengambilan') && Gate::forUser($user)->denies('payLate', $submission)) {
                throw new ActionNotAllowed('Batas pengambilan sudah lewat. Hanya admin yang bisa mencatat pembayaran.');
            }

            $submission->processing_by = $user->id;
            $submission->processing_at = now();
            $this->moveTo($submission, SubmissionStatus::Disetujui, $user);
        });
    }
}
