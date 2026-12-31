<?php

namespace App\Actions;

use App\Enums\SubmissionStatus;
use App\Models\Submission;

/** Boleh dilakukan walau batas pengajuan sudah lewat. */
class ResubmitClaim extends ClaimAction
{
    /**
     * @param  array<string, mixed>  $data
     * @param  string|null  $notaPath  kosong berarti foto lama dipertahankan
     */
    public function handle(Submission $submission, array $data, ?string $notaPath = null, ?string $posterPath = null): Submission
    {
        return $this->onLocked($submission, [SubmissionStatus::PerluRevisi], function (Submission $submission) use ($data, $notaPath, $posterPath): void {
            $semester = $submission->group->semester;
            $this->ensureLinkWritable($semester);
            $this->fillClaim($submission, $data, $semester);
            $this->fillRepresentative($submission, $submission->group);
            $submission->catatan = null;
            $replaced = [];

            // File lama tidak dihapus supaya tetap bisa ditelusuri.
            if ($notaPath !== null) {
                $replaced['nota_path_lama'] = $submission->nota_path;
                $submission->nota_path = $this->requireFile($notaPath, 'Foto nota');
                $submission->nota_hash = $this->hashOf($notaPath);
            }

            if ($posterPath !== null) {
                $replaced['poster_path_lama'] = $submission->poster_path;
                $submission->poster_path = $this->requireFile($posterPath, 'Foto poster');
            }

            $this->moveTo($submission, SubmissionStatus::Diajukan, null, data: $replaced ?: null);
        });
    }
}
