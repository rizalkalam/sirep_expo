<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\SubmissionStatus;
use App\Support\Rupiah;
use Database\Factories\ActivityLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use LogicException;

/** Riwayat hanya bisa ditambah, tidak bisa diubah atau dihapus. */
#[Fillable(['submission_id', 'user_id', 'aksi', 'status_lama', 'status_baru', 'alasan', 'data'])]
class ActivityLog extends Model
{
    /** @use HasFactory<ActivityLogFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /** Judul yang tampil di layar untuk tiap kelas aksi. */
    public const TITLES = [
        'submit_claim' => 'Pengajuan dikirim',
        'resubmit_claim' => 'Perbaikan dikirim',
        'request_revision' => 'Revisi diminta',
        'reject_claim' => 'Pengajuan ditolak',
        'reopen_rejected_claim' => 'Pengajuan dibuka kembali',
        'approve_claim' => 'Pengajuan disetujui',
        'cancel_approval' => 'Persetujuan dibatalkan',
        'start_payment' => 'Proses bayar dimulai',
        'release_payment' => 'Proses bayar dilepas',
        'record_payment' => 'Pembayaran dicatat',
        'void_payment' => 'Pencatatan bayar dibatalkan',
        'submit_dispute' => 'Sanggahan dikirim',
        'answer_dispute' => 'Sanggahan dijawab',
        'update_settings' => 'Maksimal diganti diubah',
        'update_opening_cash' => 'Kas awal diubah',
        'start_semester' => 'Semester dimulai',
        'close_cash' => 'Kas ditutup',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Riwayat tidak boleh diubah.'));
        static::deleting(fn () => throw new LogicException('Riwayat tidak boleh dihapus.'));
    }

    public function title(): string
    {
        return self::TITLES[$this->aksi] ?? Str::headline($this->aksi);
    }

    /**
     * Isi "data" yang berguna bagi panitia. ID dan lokasi file sengaja tidak ditampilkan,
     * tetapi tetap tersimpan.
     *
     * @return array<string, int|string>
     */
    public function details(): array
    {
        $data = $this->data ?? [];
        $data = [...$data, ...($data['pembayaran'] ?? [])];
        $rupiah = fn (string $key): ?string => isset($data[$key]) ? Rupiah::format((int) $data[$key]) : null;
        $diganti = fn (string $key): ?string => isset($data[$key]) ? 'Diganti' : null;

        $semester = fn (string $key): ?string => isset($data[$key]) ? Semester::labelFor((int) $data[$key]) : null;

        return array_filter([
            'Nominal lama' => $rupiah('plafon_lama'),
            'Nominal baru' => $rupiah('plafon_baru'),
            'Kas awal lama' => $rupiah('kas_awal_lama'),
            'Kas awal baru' => $rupiah('kas_awal_baru'),
            'Nominal nota' => $rupiah('nominal_nota'),
            'Biaya tidak diganti' => $rupiah('biaya_tidak_diganti'),
            // Riwayat sebelum 28 Des 2026 memakai kunci "plafon".
            'Maksimal diganti' => $rupiah('maksimal_diganti') ?? $rupiah('plafon'),
            'Nominal disetujui' => $rupiah('nominal_disetujui'),
            'Nominal yang dibatalkan' => $rupiah('nominal_disetujui_lama'),
            'Foto nota' => $diganti('nota_path_lama'),
            'Foto poster' => $diganti('poster_path_lama'),
            'Nominal' => $rupiah('nominal'),
            'Metode' => PaymentMethod::tryFrom((string) ($data['metode'] ?? ''))?->label(),
            'Dibayar pada' => isset($data['dibayar_pada']) ? Carbon::parse($data['dibayar_pada'])->format('d/m/Y H:i') : null,
            'Diambil oleh' => isset($data['pengambil_nama']) ? $data['pengambil_nama'].(($data['is_pengganti'] ?? false) ? ' (pengganti)' : '') : null,
            'NIM pengambil' => $data['pengambil_nim'] ?? null,
            'Alasan telat' => $data['alasan_telat'] ?? null,
            'Semester lama' => $semester('semester_lama'),
            'Semester baru' => $semester('semester_baru'),
            'Belum diperiksa' => $data['belum_diperiksa'] ?? null,
            'Belum dibayar' => $data['belum_dibayar'] ?? null,
            'Kas seharusnya' => $rupiah('kas_seharusnya'),
            'Tanda terima seharusnya' => $data['tanda_terima_seharusnya'] ?? null,
            'Kas dihitung' => $rupiah('kas_dihitung'),
            'Tanda terima dihitung' => $data['tanda_terima_dihitung'] ?? null,
        ], filled(...));
    }

    /** @return BelongsTo<Submission, $this> */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status_lama' => SubmissionStatus::class,
            'status_baru' => SubmissionStatus::class,
            'data' => 'array',
        ];
    }
}
