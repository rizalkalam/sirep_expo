@php
    use App\Enums\PaymentMethod;
    use App\Enums\SubmissionStatus;
    use App\Support\Rupiah;

    $status = $submission->status;
    $payment = $submission->payment;
    $pakaiRekening = filled($submission->no_rekening);
    $rekening = $pakaiRekening ? "{$submission->bank} ····".substr($submission->no_rekening, -4) : null;
    $berkas = fn (string $jenis) => route('kelompok.berkas', [$group->token, $jenis]);
    $disetujui = $submission->nominal_disetujui !== null ? Rupiah::format($submission->nominal_disetujui) : null;

    $judul = match ($status) {
        SubmissionStatus::Diajukan => 'Pengajuan sedang diperiksa',
        SubmissionStatus::PerluRevisi => 'Pengajuan perlu diperbaiki',
        SubmissionStatus::Ditolak => 'Pengajuan ditolak',
        SubmissionStatus::Disetujui => "Nominal disetujui {$disetujui}",
        default => "Sudah dibayar {$disetujui}",
    };

    $waktuKeputusan = $submission->activityLogs->where('status_baru', $status)->sortBy('id')->last()?->created_at;
    $hangus = $submission->isForfeited();
    $batasHangus = $submission->forfeitDeadline()?->format('d/m/Y');
    $sudahDibayar = in_array($status, [SubmissionStatus::SudahDiambil, SubmissionStatus::SudahDitransfer], true);

    $tahap = [[
        'keadaan' => 'selesai',
        'judul' => 'Pengajuan dikirim',
        'waktu' => $submission->created_at,
        'isi' => "Nomor bukti {$submission->no_bukti}.",
    ]];

    $tahap[] = match ($status) {
        SubmissionStatus::Diajukan => ['keadaan' => 'aktif', 'judul' => 'Sedang diperiksa', 'isi' => 'Panitia memeriksa nota dan poster.'],
        SubmissionStatus::PerluRevisi => ['keadaan' => 'revisi', 'judul' => 'Perlu revisi', 'waktu' => $waktuKeputusan, 'isi' => $hanyaBaca ? 'Belum diperbaiki sampai semester ditutup.' : 'Perbaiki sesuai catatan panitia, lalu kirim lagi.'],
        SubmissionStatus::Ditolak => ['keadaan' => 'ditolak', 'judul' => 'Ditolak', 'waktu' => $waktuKeputusan, 'isi' => 'Alasannya tertulis di halaman ini.'],
        default => ['keadaan' => 'selesai', 'judul' => 'Nota diperiksa', 'waktu' => $submission->approved_at, 'isi' => "Nominal disetujui {$disetujui}."],
    };

    if (! $sudahDibayar) {
        $tahap[] = match (true) {
            $hangus => ['keadaan' => 'ditolak', 'judul' => 'Dianggap tidak diminta', 'isi' => "Tidak diurus sampai {$batasHangus}."],
            $status === SubmissionStatus::Disetujui => ['keadaan' => 'aktif', 'judul' => $pakaiRekening ? 'Menunggu transfer' : 'Siap diambil', 'isi' => $pakaiRekening ? 'Serahkan nota asli ke panitia sebelum uang ditransfer.' : "{$submission->perwakilan_nama} mengambil uang. Bawa KTM dan nota asli."],
            default => ['keadaan' => 'menunggu', 'judul' => 'Disetujui', 'isi' => 'Panitia menentukan nominal yang diganti.'],
        };
    }

    $tahap[] = $sudahDibayar
        ? ['keadaan' => 'selesai', 'judul' => 'Sudah dibayar', 'waktu' => $payment?->dibayar_pada, 'isi' => $pakaiRekening ? 'Uang sudah ditransfer.' : 'Uang sudah diserahkan.']
        : ['keadaan' => 'menunggu', 'judul' => 'Sudah dibayar', 'isi' => $pakaiRekening ? 'Bukti transfer tampil di sini.' : 'Tanda terima ditandatangani saat uang diserahkan.'];
@endphp

<div class="grid items-start gap-6 lg:grid-cols-[minmax(0,640px)_358px] lg:grid-rows-[auto_1fr] lg:gap-x-16 lg:gap-y-8">
    <div class="min-w-0 space-y-6 lg:col-start-1 lg:space-y-8">
        <div class="space-y-3">
            <x-status :status="$status" />
            <h1 class="judul-halaman">{{ $judul }}</h1>
            <p class="text-teks-redup">Pengajuan {{ $submission->no_bukti }}, {{ $group->fullName() }}</p>
        </div>

        @if ($status === SubmissionStatus::Diajukan)
            <x-pemberitahuan judul="Menunggu pemeriksaan">Selama diperiksa, isi pengajuan tidak bisa diubah.</x-pemberitahuan>
        @elseif ($status === SubmissionStatus::PerluRevisi)
            <x-pemberitahuan jenis="peringatan" judul="Catatan panitia"><span class="whitespace-pre-line">{{ $submission->catatan }}</span></x-pemberitahuan>
            @unless ($hanyaBaca)
            <a href="#formulir" data-turbo="false" class="tombol tombol-utama w-full lg:w-auto">Perbaiki pengajuan</a>
            @endunless
        @elseif ($status === SubmissionStatus::Ditolak)
            <x-pemberitahuan jenis="bahaya" judul="Alasan penolakan">
                <p class="whitespace-pre-line">{{ $submission->catatan }}</p>
                <p class="mt-2">Tidak setuju? <a href="#sanggahan" data-turbo="false" class="font-semibold underline">Lihat bagian sanggahan</a>. {{ $kontak }}</p>
            </x-pemberitahuan>
        @elseif ($status === SubmissionStatus::Disetujui)
            @if ($hangus)
                <x-pemberitahuan jenis="bahaya" judul="Dianggap tidak diminta">
                    Reimburse ini tidak diurus sampai {{ $batasHangus }}. Jika ada kendala, sampaikan alasannya ke panitia. {{ $kontak }}
                </x-pemberitahuan>
            @elseif ($semester->isPaymentLate())
                <x-pemberitahuan jenis="bahaya" judul="Batas pengambilan sudah lewat">
                    @if ($batasHangus) Segera urus sebelum {{ $batasHangus }} berakhir. @endif
                    {{ $kontak }}
                </x-pemberitahuan>
            @endif

            @unless ($hangus)
            <x-pemberitahuan jenis="sukses" :judul="$pakaiRekening ? 'Pembayaran lewat transfer' : 'Ambil uang sesuai jadwal'">
                <p class="whitespace-pre-line">{{ $semester->jadwal_pengambilan ?? 'Jadwal belum diumumkan' }}</p>
                <p>Tempat: {{ $semester->tempat_pengambilan ?? 'belum diumumkan' }}.</p>
                <p>Batas: {{ $semester->paymentDeadline()?->format('d/m/Y') ?? 'belum diumumkan' }}.@if ($batasHangus) Lewat {{ $batasHangus }} dianggap tidak diminta.@endif</p>
                <p>
                    @if ($pakaiRekening)
                        Serahkan nota asli ke panitia sebelum uang ditransfer.
                    @else
                        Bawa KTM dan nota asli. Jika diwakilkan, pengganti wajib membawa pesan izin.
                    @endif
                </p>
            </x-pemberitahuan>
            @endunless
        @endif

        @if ($payment)
            <section class="kartu space-y-3 p-4 lg:p-6">
                <h2 class="judul-kartu">Pembayaran</h2>
                <dl class="space-y-1">
                    <x-rincian label="Nominal">{{ Rupiah::format($payment->nominal) }}</x-rincian>
                    <x-rincian label="Waktu">{{ $payment->dibayar_pada->format('d/m/Y H:i') }}</x-rincian>
                    @if ($payment->metode === PaymentMethod::Tunai)
                        <x-rincian label="Diambil oleh">{{ $payment->pengambil_nama }}@if ($payment->is_pengganti) (pengganti) @endif</x-rincian>
                    @else
                        <x-rincian label="Ditransfer ke">{{ $submission->pemilik_rekening }}, {{ $rekening }}</x-rincian>
                    @endif
                </dl>
                <a href="{{ $berkas('bukti') }}" target="_blank" rel="noreferrer" data-turbo="false" class="tombol tombol-biasa">
                    {{ $payment->metode === PaymentMethod::Tunai ? 'Lihat tanda terima' : 'Lihat bukti transfer' }}
                </a>
                <p class="text-teks-redup">Ada yang tidak sesuai? Kirim sanggahan di bawah. {{ $kontak }}
                </p>
            </section>
        @endif
    </div>

    <aside class="kartu space-y-6 px-4 py-6 lg:col-start-2 lg:row-span-2 lg:row-start-1">
        <h2 class="judul-kartu">Perjalanan pengajuan</h2>
        <x-linimasa :tahap="$tahap" />
    </aside>

    <div class="min-w-0 space-y-6 lg:col-start-1 lg:space-y-8">
        <section class="kartu space-y-3 p-4 lg:p-6">
            <h2 class="judul-kartu">Rincian pengajuan</h2>
            <dl class="space-y-1">
                <x-rincian label="Judul poster">{{ $submission->judul_poster }}</x-rincian>
                <x-rincian label="Nominal nota">{{ Rupiah::format($submission->nominal_nota) }}</x-rincian>
                @if ($disetujui)
                    @if ($submission->biaya_tidak_diganti > 0)
                        <x-rincian label="Tidak diganti">{{ Rupiah::format($submission->biaya_tidak_diganti) }}</x-rincian>
                    @endif
                    @if ($submission->approvedLimit() !== null)
                        <x-rincian label="Maksimal diganti saat disetujui">{{ Rupiah::format($submission->approvedLimit()) }}</x-rincian>
                    @endif
                    <x-rincian label="Nominal disetujui">{{ $disetujui }}</x-rincian>
                @endif
                <x-rincian label="Cara pembayaran">{{ $pakaiRekening ? 'Transfer' : 'Tunai' }}</x-rincian>
                @if ($pakaiRekening)
                    <x-rincian label="Rekening tujuan">{{ $rekening }}</x-rincian>
                @endif
                <x-rincian label="Percetakan">{{ $submission->percetakan }}</x-rincian>
                <x-rincian label="Tanggal cetak">{{ $submission->tanggal_cetak->format('d/m/Y') }}</x-rincian>
                <x-rincian label="Perwakilan">{{ $submission->perwakilan_nama }}</x-rincian>
                <x-rincian label="NIM">{{ $submission->perwakilan_nim }}</x-rincian>
            </dl>
            <div class="flex flex-wrap gap-2">
                <a href="{{ $berkas('nota') }}" target="_blank" rel="noreferrer" data-turbo="false" class="tombol tombol-biasa">Lihat foto nota</a>
                <a href="{{ $berkas('poster') }}" target="_blank" rel="noreferrer" data-turbo="false" class="tombol tombol-biasa">Lihat foto poster</a>
            </div>
        </section>

        @if ($submission->disputes->isNotEmpty() || ! in_array($status, [SubmissionStatus::Diajukan, SubmissionStatus::PerluRevisi], true))
            @include('kelompok.sanggahan')
        @endif

        @if ($status === SubmissionStatus::PerluRevisi && ! $hanyaBaca)
            @include('kelompok.formulir')
        @endif
    </div>
</div>
