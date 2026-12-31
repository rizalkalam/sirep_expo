<?php

namespace App\Actions;

use App\Enums\PaymentMethod;
use App\Enums\PaymentMethodOption;
use App\Enums\SubmissionStatus;
use App\Exceptions\ActionNotAllowed;
use App\Models\Payment;
use App\Models\Semester;
use App\Models\Submission;
use App\Models\User;
use App\Support\PaymentDetails;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Gate;

class RecordPayment extends ClaimAction
{
    public function handle(Submission $submission, User $user, PaymentDetails $details): Payment
    {
        $this->authorize($user, 'pay', $submission);
        $payment = new Payment;

        try {
            $this->onLocked($submission, [SubmissionStatus::Disetujui], function (Submission $submission) use ($user, $details, &$payment): void {
                $this->ensureNotApprover($submission, $user);

                if ($submission->processing_by !== $user->id) {
                    throw new ActionNotAllowed('Mulai proses bayar lebih dulu, atau proses ini sudah diambil alih orang lain.');
                }

                if ((int) $submission->nominal_disetujui <= 0) {
                    throw new ActionNotAllowed('Nominal yang disetujui tidak sah.');
                }

                $payment = $this->build($submission, $user, $details, $submission->group->semester);
                $payment->save();

                $this->clearProcessing($submission);
                $this->moveTo(
                    $submission,
                    $details->metode === PaymentMethod::Tunai ? SubmissionStatus::SudahDiambil : SubmissionStatus::SudahDitransfer,
                    $user,
                    data: [
                        'payment_id' => $payment->id,
                        'nominal' => $payment->nominal,
                        'metode' => $payment->metode->value,
                        // Hanya admin yang bisa sampai di sini sebagai penyetujunya sendiri.
                        ...($submission->approved_by === $user->id ? ['dibayar_penyetuju' => true] : []),
                    ],
                );
            });
        } catch (UniqueConstraintViolationException) {
            throw new ActionNotAllowed('Pengajuan ini sudah memiliki catatan pembayaran.');
        }

        return $payment;
    }

    private function build(Submission $submission, User $user, PaymentDetails $details, Semester $semester): Payment
    {
        if ($semester->metode_bayar !== PaymentMethodOption::Keduanya && $semester->metode_bayar->value !== $details->metode->value) {
            throw new ActionNotAllowed("Metode bayar yang berlaku hanya {$semester->metode_bayar->label()}.");
        }

        if (! $details->notaAsliDiterima) {
            throw new ActionNotAllowed('Nota asli wajib diterima dan dicap sebelum pembayaran dicatat.');
        }

        $payment = new Payment;
        $payment->submission_id = $submission->id;
        $payment->metode = $details->metode;
        $payment->nominal = $submission->nominal_disetujui;
        $payment->nota_asli_diterima = true;
        $payment->dibayar_pada = now();
        $payment->dibayar_oleh = $user->id;

        if ($semester->isPaymentLate()) {
            if (Gate::forUser($user)->denies('payLate', $submission)) {
                throw new ActionNotAllowed('Batas pengambilan sudah lewat. Hanya admin yang bisa mencatat pembayaran.');
            }

            $payment->alasan_telat = $this->requireReason((string) $details->alasanTelat);
        }

        if ($details->metode === PaymentMethod::Transfer) {
            if (blank($submission->no_rekening)) {
                throw new ActionNotAllowed('Kelompok ini belum mengisi nomor rekening.');
            }

            $payment->bukti_path = $this->requireFile($details->buktiPath, 'Bukti transfer');

            return $payment;
        }

        if (blank($details->pengambilNama) || blank($details->pengambilNim)) {
            throw new ActionNotAllowed('Nama dan NIM pengambil wajib diisi.');
        }

        if (! $details->isPengganti && trim($details->pengambilNim) !== $submission->perwakilan_nim) {
            throw new ActionNotAllowed('NIM pengambil tidak sama dengan NIM perwakilan terdaftar. Jika diwakilkan, pilih pengganti dan unggah foto pesan izin.');
        }

        $payment->pengambil_nama = $details->pengambilNama;
        $payment->pengambil_nim = trim($details->pengambilNim);
        $payment->bukti_path = $this->requireFile($details->buktiPath, 'Foto tanda terima');
        $payment->is_pengganti = $details->isPengganti;

        if ($details->isPengganti) {
            $payment->izin_path = $this->requireFile($details->izinPath, 'Foto pesan izin');
        }

        return $payment;
    }
}
