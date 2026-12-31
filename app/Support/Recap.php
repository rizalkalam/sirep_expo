<?php

namespace App\Support;

use App\Enums\PaymentMethod;
use App\Enums\SubmissionStatus;
use App\Models\Payment;
use App\Models\Semester;
use App\Models\Submission;

/** Satu-satunya hitungan rekap, untuk satu semester. Dipakai dasbor, tutup kas, dan ekspor supaya angkanya selalu sama. */
final readonly class Recap
{
    /** @param  array<string, array{status: SubmissionStatus, count: int, amount: int, isApproved: bool}>  $statuses */
    private function __construct(
        public array $statuses,
        public int $openingCash,
        public int $cashPaid,
        public int $receipts,
        public int $transferPaid,
        public int $notSubmitted,
    ) {}

    public static function of(Semester $semester): self
    {
        $claims = Submission::query()->inSemester($semester)->toBase()
            ->selectRaw('status, COUNT(*) AS jumlah, SUM(nominal_nota) AS nota, SUM(nominal_disetujui) AS disetujui')
            ->groupBy('status')->get()->keyBy('status');
        $payments = Payment::query()->inSemester($semester)->toBase()
            ->selectRaw('metode, COUNT(*) AS jumlah, SUM(nominal) AS total')
            ->groupBy('metode')->get()->keyBy('metode');

        $statuses = [];

        foreach (SubmissionStatus::cases() as $status) {
            $row = $claims->get($status->value);
            // Sebelum disetujui hanya ada nominal nota.
            $isApproved = in_array($status, [SubmissionStatus::Disetujui, SubmissionStatus::SudahDiambil, SubmissionStatus::SudahDitransfer], true);
            $statuses[$status->value] = [
                'status' => $status,
                'count' => (int) $row?->jumlah,
                'amount' => (int) ($isApproved ? $row?->disetujui : $row?->nota),
                'isApproved' => $isApproved,
            ];
        }

        return new self(
            statuses: $statuses,
            openingCash: $semester->kas_awal,
            cashPaid: (int) $payments->get(PaymentMethod::Tunai->value)?->total,
            // Setiap pembayaran tunai punya satu tanda terima yang ditandatangani.
            receipts: (int) $payments->get(PaymentMethod::Tunai->value)?->jumlah,
            transferPaid: (int) $payments->get(PaymentMethod::Transfer->value)?->total,
            notSubmitted: $semester->groups()->doesntHave('submission')->count(),
        );
    }

    /** Bisa minus jika kas awal di Pengaturan keliru. */
    public function expectedCash(): int
    {
        return $this->openingCash - $this->cashPaid;
    }

    /** Uang yang masih harus disiapkan. */
    public function unpaid(): int
    {
        return $this->statuses[SubmissionStatus::Disetujui->value]['amount'];
    }
}
