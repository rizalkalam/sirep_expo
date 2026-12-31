<?php

namespace App\Support;

use App\Enums\PaymentMethod;
use App\Models\Semester;
use App\Models\Submission;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;

/**
 * Pesan WhatsApp dari bagian "Template pesan" di docs/PRD.md, dengan data yang sudah terisi.
 * Tautan rahasia kelompok dan nomor rekening lengkap tidak pernah dimasukkan.
 */
final readonly class Message
{
    private const PLACEHOLDER = '[belum diisi]';

    /** @param  list<string>  $missing  nama isian Pengaturan yang masih kosong */
    private function __construct(
        public string $title,
        public string $text,
        public array $missing = [],
    ) {}

    public static function announcement(Semester $semester): self
    {
        return self::make('Pengumuman aturan', [
            'Maksimal diganti per kelompok' => $semester->plafon > 0 ? Rupiah::format($semester->plafon) : null,
            'Batas pengajuan' => $semester->batas_pengajuan,
            'Kontak panitia' => $semester->kontak,
        ], fn (string $plafon, string $batas, string $kontak): string => "Halo semuanya! Biaya cetak poster A1 akan diganti panitia maksimal {$plafon} per kelompok. "
            .'Mohon simpan *nota asli*, foto poster yang sudah dicetak, dan tentukan *satu perwakilan* untuk pengambilan. '
            ."Isi formulir lewat tautan khusus yang dikirim panitia ke setiap kelompok, paling lambat {$batas}. "
            .'Aturan lengkap: '.url('/').". Jika ada pertanyaan, hubungi {$kontak}. Terima kasih!");
    }

    /** @return list<self> pesan yang cocok dengan status pengajuan */
    public static function forSubmission(Submission $submission, Semester $semester): array
    {
        if ($submission->payment !== null) {
            return [self::confirmation($submission, $semester), self::claimAnswer($submission)];
        }

        return $submission->nominal_disetujui !== null ? [self::schedule($submission, $semester)] : [];
    }

    private static function schedule(Submission $submission, Semester $semester): self
    {
        $opening = "Halo {$submission->group->fullName()}. Reimburse poster A1 sebesar ".Rupiah::format($submission->nominal_disetujui).' sudah disetujui';
        $byTransfer = filled($submission->no_rekening);
        $forfeit = $submission->forfeitDeadline()?->format('d/m/Y');
        $closing = $forfeit === null ? '' : ' Jika '.($byTransfer ? 'nota tidak diserahkan' : 'tidak diambil')." sampai {$forfeit} dianggap tidak diminta.";

        return self::make($byTransfer ? 'Jadwal penyerahan nota' : 'Jadwal pengambilan', [
            'Jadwal pengambilan' => $semester->jadwal_pengambilan,
            'Tempat pengambilan' => $semester->tempat_pengambilan,
            'Batas pengambilan' => $semester->paymentDeadline(),
        ], fn (string $jadwal, string $tempat, string $batas): string => $byTransfer
            ? "{$opening} dan akan ditransfer ke rekening {$submission->bank} berakhiran ".substr($submission->no_rekening, -4).'. '
                ."Sebelum ditransfer, mohon serahkan *nota asli* ke panitia: {$jadwal}, di {$tempat}. Batas akhir {$batas}.{$closing}"
            : "{$opening}. Pengambilan oleh {$submission->perwakilan_nama}: {$jadwal}, di {$tempat}. "
                ."Mohon bawa *KTM dan nota asli*. Batas akhir pengambilan {$batas}.{$closing}");
    }

    private static function confirmation(Submission $submission, Semester $semester): self
    {
        return self::make('Konfirmasi pembayaran', [
            'Batas sanggahan' => $semester->disputeDeadline(),
        ], fn (string $batas): string => "Halo {$submission->group->fullName()}. Reimburse poster A1 sebesar ".Rupiah::format($submission->payment->nominal)
            .' '.self::received($submission).". Jika ada yang tidak sesuai, mohon kabari kami paling lambat {$batas}. Terima kasih!");
    }

    private static function claimAnswer(Submission $submission): self
    {
        $proof = $submission->payment->metode === PaymentMethod::Tunai ? 'Tanda terimanya' : 'Bukti transfernya';

        return new self('Menjawab klaim belum menerima', 'Halo, terima kasih sudah menghubungi kami. Berdasarkan catatan kami, '
            ."reimburse {$submission->group->fullName()} ".self::received($submission).". {$proof} kami lampirkan. "
            .'Mohon dicek dulu dengan anggota kelompok, dan kabari kami jika masih ada yang tidak sesuai.');
    }

    /** Siapa yang menerima, kapan, dan nomor buktinya. */
    private static function received(Submission $submission): string
    {
        $payment = $submission->payment;
        $how = $payment->metode === PaymentMethod::Tunai
            ? "sudah diterima oleh {$payment->pengambil_nama}"
            : "sudah ditransfer ke rekening {$submission->bank} atas nama {$submission->pemilik_rekening}";

        return "{$how} pada {$payment->dibayar_pada->format('d/m/Y H:i')} dengan nomor bukti {$submission->no_bukti}";
    }

    /**
     * Isian kosong diberi penanda di teks dan dicatat di $missing, supaya halaman bisa memperingatkan.
     *
     * @param  array<string, CarbonInterface|string|null>  $settings
     * @param  callable(string...): string  $text
     */
    private static function make(string $title, array $settings, callable $text): self
    {
        $values = array_map(fn (mixed $value): string => match (true) {
            blank($value) => self::PLACEHOLDER,
            $value instanceof CarbonInterface => $value->format('d/m/Y'),
            default => Str::squish($value),
        }, $settings);

        return new self($title, $text(...array_values($values)), array_keys(array_filter($settings, blank(...))));
    }
}
