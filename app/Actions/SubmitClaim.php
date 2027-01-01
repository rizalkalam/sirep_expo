<?php

namespace App\Actions;

use App\Enums\SubmissionStatus;
use App\Exceptions\ActionNotAllowed;
use App\Models\Group;
use App\Models\Semester;
use App\Models\Submission;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class SubmitClaim extends ClaimAction
{
    /** @param  array<string, mixed>  $data  isian formulir yang sudah divalidasi */
    public function handle(Group $group, array $data, string $notaPath, string $posterPath): Submission
    {
        if (($data['setuju_aturan'] ?? false) !== true) {
            throw new ActionNotAllowed(__('Aturan reimburse harus disetujui.'));
        }

        $this->requireFile($notaPath, 'Foto nota');
        $this->requireFile($posterPath, 'Foto poster');

        // Dibaca sebelum transaksi, supaya kunci di bawah menjadi pembacaan pertama.
        $semester = $group->semester;

        try {
            return DB::transaction(function () use ($group, $data, $notaPath, $posterPath, $semester): Submission {
                // Kunci ini membuat pengajuan antre satu per satu, sehingga nomor bukti tidak kembar.
                $semester = $semester->lock();
                $this->ensureLinkWritable($semester);

                if ($semester->isPast('batas_pengajuan')) {
                    throw new ActionNotAllowed(__('Batas waktu pengajuan sudah lewat.'));
                }

                if ($group->submission()->exists()) {
                    throw $this->alreadySubmitted();
                }

                $submission = new Submission;
                $this->fillClaim($submission, $data, $semester);
                $this->fillRepresentative($submission, $group);
                $submission->group_id = $group->id;
                $submission->no_bukti = $this->nextNumber($semester);
                $submission->nota_path = $notaPath;
                $submission->nota_hash = $this->hashOf($notaPath);
                $submission->poster_path = $posterPath;
                $submission->setuju_aturan_pada = now();
                $this->moveTo($submission, SubmissionStatus::Diajukan, null);

                return $submission;
            }, attempts: 3);
        } catch (UniqueConstraintViolationException) {
            throw $this->alreadySubmitted();
        }
    }

    private function alreadySubmitted(): ActionNotAllowed
    {
        return new ActionNotAllowed(__('Kelompok ini sudah mengirim pengajuan.'));
    }

    /** Nomor urut mulai dari 001 di setiap semester. */
    private function nextNumber(Semester $semester): string
    {
        $last = (int) Submission::query()->inSemester($semester)
            ->selectRaw('MAX(CAST(SUBSTRING(no_bukti, ?) AS UNSIGNED)) AS nomor', [strlen($semester->awalan_bukti) + 1])
            ->value('nomor');

        return $semester->awalan_bukti.sprintf('%03d', $last + 1);
    }
}
