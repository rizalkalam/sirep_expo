<?php

namespace App\Actions;

use App\Enums\SubmissionStatus;
use App\Exceptions\ActionNotAllowed;
use App\Models\Dispute;
use App\Models\Semester;
use App\Models\Submission;

/** Kelompok menyanggah keputusan panitia. Status pengajuan tidak berubah. */
class SubmitDispute extends ClaimAction
{
    public function handle(Submission $submission, string $text): Dispute
    {
        $text = trim($text);

        if ($text === '') {
            throw new ActionNotAllowed(__('Isi sanggahan wajib diisi.'));
        }

        $dispute = new Dispute(['isi' => $text]);

        // Kunci baris membuat dua kiriman bersamaan tetap menghasilkan satu sanggahan.
        $this->onLocked($submission, SubmissionStatus::cases(), function (Submission $submission) use ($dispute): void {
            $reason = self::closedReason($submission, $submission->group->semester);

            if ($reason !== null) {
                throw new ActionNotAllowed($reason);
            }

            $submission->disputes()->save($dispute);
            $this->moveTo($submission, $submission->status, null, data: ['dispute_id' => $dispute->id]);
        });

        return $dispute;
    }

    /** Alasan sanggahan tidak bisa dikirim sekarang, atau null jika bisa. */
    public static function closedReason(Submission $submission, Semester $semester): ?string
    {
        return match (true) {
            $semester->isReadOnly() => __('Semester ini sudah ditutup, jadi sanggahan tidak bisa dikirim lagi.'),
            in_array($submission->status, [SubmissionStatus::Diajukan, SubmissionStatus::PerluRevisi], true) => __('Sanggahan bisa dikirim setelah pengajuan disetujui, ditolak, atau dibayar.'),
            $submission->disputes()->whereNull('dijawab_pada')->exists() => __('Sanggahan sebelumnya belum dijawab. Tunggu balasan panitia.'),
            $semester->isPast('batas_sanggahan') => __('Batas sanggahan sudah lewat.'),
            default => null,
        };
    }
}
