<?php

namespace App\Actions;

use App\Enums\SubmissionStatus;
use App\Exceptions\ActionNotAllowed;
use App\Models\Group;
use App\Models\Setting;
use App\Models\Submission;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class SubmitClaim extends ClaimAction
{
    private const ALREADY_SUBMITTED = 'Kelompok ini sudah mengirim pengajuan.';

    /** @param  array<string, mixed>  $data  isian formulir yang sudah divalidasi */
    public function handle(Group $group, array $data, string $notaPath, string $posterPath): Submission
    {
        if (($data['setuju_aturan'] ?? false) !== true) {
            throw new ActionNotAllowed('Aturan reimburse harus disetujui.');
        }

        $this->requireFile($notaPath, 'Foto nota');
        $this->requireFile($posterPath, 'Foto poster');

        // Baris pengaturan dipastikan ada sebelum transaksi, supaya kunci di bawah menjadi pembacaan pertama.
        Setting::current();

        try {
            return DB::transaction(function () use ($group, $data, $notaPath, $posterPath): Submission {
                // Kunci ini membuat pengajuan antre satu per satu, sehingga nomor bukti tidak kembar.
                $setting = Setting::locked();

                if ($setting->isPast('batas_pengajuan')) {
                    throw new ActionNotAllowed('Batas waktu pengajuan sudah lewat.');
                }

                if ($group->submission()->exists()) {
                    throw new ActionNotAllowed(self::ALREADY_SUBMITTED);
                }

                $submission = new Submission;
                $this->fillClaim($submission, $data, $setting);
                $this->fillRepresentative($submission, $group);
                $submission->group_id = $group->id;
                $submission->no_bukti = $this->nextNumber();
                $submission->nota_path = $notaPath;
                $submission->nota_hash = $this->hashOf($notaPath);
                $submission->poster_path = $posterPath;
                $submission->setuju_aturan_pada = now();
                $this->moveTo($submission, SubmissionStatus::Diajukan, null);

                return $submission;
            }, attempts: 3);
        } catch (UniqueConstraintViolationException) {
            throw new ActionNotAllowed(self::ALREADY_SUBMITTED);
        }
    }

    private function nextNumber(): string
    {
        $last = (int) Submission::query()->selectRaw('MAX(CAST(SUBSTRING(no_bukti, 4) AS UNSIGNED)) AS nomor')->value('nomor');

        return sprintf('RB-%03d', $last + 1);
    }
}
