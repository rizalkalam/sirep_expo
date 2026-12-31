<?php

namespace App\Support;

use App\Models\Payment;
use App\Models\Semester;
use App\Models\Submission;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\DateTimeCell;
use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

/** Ekspor Excel berisi lembar Pengajuan, Pembayaran, dan Rekap. */
class RecapFile
{
    /** Menulis ke file sementara dan mengembalikan lokasinya. */
    public static function create(?Semester $semester = null): string
    {
        $semester ??= Semester::current();
        $path = tempnam(sys_get_temp_dir(), 'rekap');
        $writer = new Writer;
        $writer->openToFile($path);

        // Dalam satu transaksi, pembayaran yang masuk di tengah ekspor tidak membuat antarlembar berbeda.
        DB::transaction(function () use ($writer, $semester): void {
            $writer->getCurrentSheet()->setName('Pengajuan');
            self::claims($writer, $semester);
            $writer->addNewSheetAndMakeItCurrent()->setName('Pembayaran');
            self::payments($writer, $semester);
            $writer->addNewSheetAndMakeItCurrent()->setName('Rekap');
            self::recap($writer, $semester);
        });

        $writer->close();

        return $path;
    }

    private static function claims(Writer $writer, Semester $semester): void
    {
        $writer->addRow(self::heading(
            'No. bukti', 'Mata kuliah', 'Kelas', 'Angkatan', 'Kelompok', 'Perwakilan', 'NIM', 'WhatsApp', 'Judul poster', 'Percetakan',
            'Nomor nota', 'Tanggal cetak', 'Dikirim', 'Nominal nota', 'Biaya tidak diganti', 'Nominal disetujui', 'Status', 'Catatan',
            'Disetujui oleh', 'Disetujui pada', 'Bank', 'Nomor rekening', 'Pemilik rekening',
        ));

        foreach (Submission::query()->inSemester($semester)->with(['group', 'approver'])->lazyById() as $claim) {
            $writer->addRow(self::row(
                $claim->no_bukti, $claim->group->mata_kuliah, $claim->group->kelas, (string) $claim->group->angkatan, $claim->group->nama,
                $claim->perwakilan_nama, $claim->perwakilan_nim, $claim->whatsapp, $claim->judul_poster, $claim->percetakan,
                $claim->nomor_nota, self::date($claim->tanggal_cetak, 'dd/mm/yyyy'), $claim->created_at, $claim->nominal_nota, $claim->biaya_tidak_diganti,
                $claim->nominal_disetujui, $claim->status->label(), $claim->catatan,
                $claim->approver?->name, $claim->approved_at, $claim->bank, $claim->no_rekening, $claim->pemilik_rekening,
            ));
        }
    }

    private static function payments(Writer $writer, Semester $semester): void
    {
        $writer->addRow(self::heading(
            'No. bukti', 'Kelompok', 'Metode', 'Nominal', 'Dibayar pada', 'Dicatat oleh', 'Pengambil', 'NIM pengambil', 'Pengganti', 'Alasan telat',
        ));

        foreach (Payment::query()->inSemester($semester)->with(['submission.group', 'payer'])->lazyById() as $payment) {
            $writer->addRow(self::row(
                $payment->submission->no_bukti, $payment->submission->group->fullName(), $payment->metode->label(), $payment->nominal, $payment->dibayar_pada,
                $payment->payer->name, $payment->pengambil_nama, $payment->pengambil_nim, $payment->is_pengganti ? 'Ya' : 'Tidak', $payment->alasan_telat,
            ));
        }
    }

    private static function recap(Writer $writer, Semester $semester): void
    {
        $recap = Recap::of($semester->fresh());

        $writer->addRow(self::heading('Status', 'Jumlah', 'Nominal', 'Dihitung dari'));
        foreach ($recap->statuses as $row) {
            $writer->addRow(self::row($row['status']->label(), $row['count'], $row['amount'], $row['isApproved'] ? 'Nominal disetujui' : 'Nominal nota'));
        }

        $writer->addRow(self::row(''));
        $writer->addRow(self::heading('Uang dan kas', 'Nilai'));
        foreach ([
            'Semester' => $semester->label(),
            'Kas awal' => $recap->openingCash,
            'Total tunai' => $recap->cashPaid,
            'Kas seharusnya' => $recap->expectedCash(),
            'Jumlah tanda terima' => $recap->receipts,
            'Total transfer' => $recap->transferPaid,
            'Disetujui, belum dibayar' => $recap->unpaid(),
            'Kelompok belum mengajukan' => $recap->notSubmitted,
            'Diekspor pada' => now(),
        ] as $label => $value) {
            $writer->addRow(self::row($label, $value));
        }
    }

    private static function heading(string ...$labels): Row
    {
        $style = (new Style)->withFontBold(true);

        return new Row(array_map(fn (string $label): Cell => new StringCell($label, $style), $labels));
    }

    /** String selalu menjadi sel teks, supaya nol di depan tetap ada dan isian berawalan "=" tidak menjadi rumus. */
    private static function row(Cell|DateTimeInterface|int|string|null ...$values): Row
    {
        return new Row(array_map(fn (Cell|DateTimeInterface|int|string|null $value): Cell => match (true) {
            $value instanceof Cell => $value,
            $value instanceof DateTimeInterface => self::date($value),
            is_int($value) => new NumericCell($value),
            default => new StringCell((string) $value),
        }, $values));
    }

    private static function date(DateTimeInterface $value, string $format = 'dd/mm/yyyy hh:mm'): DateTimeCell
    {
        return new DateTimeCell($value, (new Style)->withFormat($format));
    }
}
