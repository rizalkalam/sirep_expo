@php
    use App\Enums\PaymentMethod;
    use App\Enums\SubmissionStatus;
    use App\Support\Rupiah;

    $status = $submission->status;
    $payment = $submission->payment;
    $pakaiRekening = filled($submission->no_rekening);
    $rekening = $pakaiRekening ? "{$submission->bank} ····".substr($submission->no_rekening, -4) : null;
    $berkas = fn (string $jenis) => route('kelompok.berkas', [$group->token, $jenis]);
@endphp

<section class="kartu p-5">
    <div class="flex items-center justify-between gap-3">
        <h2 class="text-lg font-semibold">{{ $submission->no_bukti }}</h2>
        <x-status :status="$status" />
    </div>

    @if ($submission->nominal_disetujui !== null)
        <p class="mt-3 text-sm text-teks-redup">Nominal disetujui</p>
        <p class="inline-block border-b-4 border-kedua text-[28px] font-semibold">{{ Rupiah::format($submission->nominal_disetujui) }}</p>
    @endif

    @if ($status === SubmissionStatus::Diajukan)
        <p class="mt-3 text-sm">Pengajuan sedang diperiksa panitia. Selama diperiksa, isinya tidak bisa diubah.</p>
    @elseif ($status === SubmissionStatus::PerluRevisi)
        <p class="mt-3 text-sm font-medium">Alasan revisi</p>
        <p class="text-sm whitespace-pre-line">{{ $submission->catatan }}</p>
        <p class="mt-2 text-sm">Perbaiki lewat formulir di bawah, lalu kirim lagi.</p>
    @elseif ($status === SubmissionStatus::Ditolak)
        <p class="mt-3 text-sm font-medium">Alasan penolakan</p>
        <p class="text-sm whitespace-pre-line">{{ $submission->catatan }}</p>
        <p class="mt-2 text-sm">{{ $kontak }}</p>
    @endif
</section>

@if ($status === SubmissionStatus::Disetujui)
    <section class="kartu p-5">
        <h2 class="text-lg font-semibold">{{ $pakaiRekening ? 'Pembayaran' : 'Pengambilan' }}</h2>

        @if ($setting->isPast('batas_pengambilan'))
            <p class="mt-2 text-sm font-medium text-[#a61b1b]">Batas pengambilan sudah lewat. {{ $kontak }}</p>
        @endif

        <dl class="divide-y divide-slate-200 text-sm">
            @if ($pakaiRekening)
                <x-rincian label="Rekening tujuan">{{ $rekening }}</x-rincian>
            @endif
            <x-rincian label="Jadwal"><span class="whitespace-pre-line">{{ $setting->jadwal_pengambilan ?? 'Belum diumumkan' }}</span></x-rincian>
            <x-rincian label="Tempat">{{ $setting->tempat_pengambilan ?? 'Belum diumumkan' }}</x-rincian>
            <x-rincian label="Batas">{{ $setting->batas_pengambilan?->format('d/m/Y') ?? 'Belum diumumkan' }}</x-rincian>
        </dl>

        <p class="mt-3 rounded-lg bg-utama-muda px-4 py-3 text-sm">
            @if ($pakaiRekening)
                Serahkan nota asli ke panitia sebelum uang ditransfer.
            @else
                {{ $submission->perwakilan_nama }} membawa KTM dan nota asli. Jika diwakilkan, pengganti wajib membawa pesan izin.
            @endif
        </p>
    </section>
@endif

@if ($payment)
    <section class="kartu p-5">
        <h2 class="text-lg font-semibold">Sudah dibayar</h2>
        <dl class="divide-y divide-slate-200 text-sm">
            <x-rincian label="Nominal">{{ Rupiah::format($payment->nominal) }}</x-rincian>
            <x-rincian label="Waktu">{{ $payment->dibayar_pada->format('d/m/Y H:i') }}</x-rincian>
            @if ($payment->metode === PaymentMethod::Tunai)
                <x-rincian label="Diambil oleh">{{ $payment->pengambil_nama }}@if ($payment->is_pengganti) (pengganti) @endif</x-rincian>
            @else
                <x-rincian label="Ditransfer ke">{{ $submission->pemilik_rekening }}, {{ $rekening }}</x-rincian>
            @endif
        </dl>
        <a href="{{ $berkas('bukti') }}" target="_blank" rel="noreferrer" data-turbo="false" class="tombol tombol-biasa mt-3">
            {{ $payment->metode === PaymentMethod::Tunai ? 'Lihat tanda terima' : 'Lihat bukti transfer' }}
        </a>
        <p class="mt-3 text-sm">Ada yang tidak sesuai? {{ $kontak }}
            @if ($setting->batas_sanggahan) Paling lambat {{ $setting->batas_sanggahan->format('d/m/Y') }}. @endif
        </p>
    </section>
@endif

<section class="kartu p-5">
    <h2 class="text-lg font-semibold">Data pengajuan</h2>
    <dl class="divide-y divide-slate-200 text-sm">
        <x-rincian label="Judul poster">{{ $submission->judul_poster }}</x-rincian>
        <x-rincian label="Perwakilan">{{ $submission->perwakilan_nama }} ({{ $submission->perwakilan_nim }})</x-rincian>
        <x-rincian label="Percetakan">{{ $submission->percetakan }}</x-rincian>
        <x-rincian label="Tanggal cetak">{{ $submission->tanggal_cetak->format('d/m/Y') }}</x-rincian>
        <x-rincian label="Nominal pada nota">{{ Rupiah::format($submission->nominal_nota) }}</x-rincian>
        @if ($submission->biaya_tidak_diganti > 0 && $submission->nominal_disetujui !== null)
            <x-rincian label="Tidak diganti">{{ Rupiah::format($submission->biaya_tidak_diganti) }}</x-rincian>
        @endif
    </dl>
    <div class="mt-3 flex flex-wrap gap-2">
        <a href="{{ $berkas('nota') }}" target="_blank" rel="noreferrer" data-turbo="false" class="tombol tombol-biasa">Lihat foto nota</a>
        <a href="{{ $berkas('poster') }}" target="_blank" rel="noreferrer" data-turbo="false" class="tombol tombol-biasa">Lihat foto poster</a>
    </div>
</section>
