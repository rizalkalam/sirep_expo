<?php

namespace App\Actions;

use App\Enums\SubmissionStatus;
use App\Exceptions\ActionNotAllowed;
use App\Models\Dispute;
use App\Models\Submission;
use App\Models\User;

/** Membalas sanggahan. Jika sanggahan diterima, statusnya diubah terpisah, misalnya lewat ReopenRejectedClaim. */
class AnswerDispute extends ClaimAction
{
    public function handle(Dispute $dispute, User $user, string $reply): Dispute
    {
        $this->authorize($user, 'communicate', $dispute->submission);
        $reply = trim($reply);

        if ($reply === '') {
            throw new ActionNotAllowed('Balasan wajib diisi.');
        }

        $this->onLocked($dispute->submission, SubmissionStatus::cases(), function (Submission $submission) use ($dispute, $user, $reply): void {
            $dispute->refresh();

            if ($dispute->dijawab_pada !== null) {
                throw new ActionNotAllowed("Sanggahan ini sudah dijawab oleh {$dispute->responder->name}.");
            }

            $dispute->balasan = $reply;
            $dispute->dijawab_oleh = $user->id;
            $dispute->dijawab_pada = now();
            $dispute->save();
            $this->moveTo($submission, $submission->status, $user, data: ['dispute_id' => $dispute->id]);
        });

        return $dispute;
    }
}
