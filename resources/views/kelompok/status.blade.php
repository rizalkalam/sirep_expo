@php
    use App\Enums\PaymentMethod;
    use App\Enums\SubmissionStatus;
    use App\Support\DateText;
    use App\Support\Rupiah;

    $status = $submission->status;
    $payment = $submission->payment;
    $pakaiRekening = filled($submission->no_rekening);
    $rekening = $pakaiRekening ? "{$submission->bank} ····".substr($submission->no_rekening, -4) : null;
    $berkas = fn (string $jenis) => route('kelompok.berkas', [$group->token, $jenis]);
    $disetujui = $submission->nominal_disetujui !== null ? Rupiah::format($submission->nominal_disetujui) : null;

    $judul = match ($status) {
        SubmissionStatus::Diajukan => __('Pengajuan sedang diperiksa'),
        SubmissionStatus::PerluRevisi => __('Pengajuan perlu diperbaiki'),
        SubmissionStatus::Ditolak => __('Pengajuan ditolak'),
        SubmissionStatus::Disetujui => __('Nominal disetujui :nominal', ['nominal' => $disetujui]),
        default => __('Sudah dibayar :nominal', ['nominal' => $disetujui]),
    };

    $waktuKeputusan = $submission->activityLogs->where('status_baru', $status)->sortBy('id')->last()?->created_at;
    $hangus = $submission->isForfeited();
    $batasHangus = DateText::date($submission->forfeitDeadline());
    $sudahDibayar = in_array($status, [SubmissionStatus::SudahDiambil, SubmissionStatus::SudahDitransfer], true);

    $tahap = [[
        'keadaan' => 'selesai',
        'judul' => __('Pengajuan dikirim'),
        'waktu' => $submission->created_at,
        'isi' => __('Nomor bukti :nomor.', ['nomor' => $submission->no_bukti]),
    ]];

    $tahap[] = match ($status) {
        SubmissionStatus::Diajukan => ['keadaan' => 'aktif', 'judul' => __('Sedang diperiksa'), 'isi' => __('Panitia memeriksa nota dan poster.')],
        SubmissionStatus::PerluRevisi => ['keadaan' => 'revisi', 'judul' => __('Perlu revisi'), 'waktu' => $waktuKeputusan, 'isi' => $hanyaBaca ? __('Belum diperbaiki sampai semester ditutup.') : __('Perbaiki sesuai catatan panitia, lalu kirim lagi.')],
        SubmissionStatus::Ditolak => ['keadaan' => 'ditolak', 'judul' => __('Ditolak'), 'waktu' => $waktuKeputusan, 'isi' => __('Alasannya tertulis di halaman ini.')],
        default => ['keadaan' => 'selesai', 'judul' => __('Nota diperiksa'), 'waktu' => $submission->approved_at, 'isi' => __('Nominal disetujui :nominal', ['nominal' => $disetujui]).'.'],
    };

    if (! $sudahDibayar) {
        $tahap[] = match (true) {
            $hangus => ['keadaan' => 'ditolak', 'judul' => __('Dianggap tidak diminta'), 'isi' => __('Tidak diurus sampai :tanggal.', ['tanggal' => $batasHangus])],
            $status === SubmissionStatus::Disetujui => ['keadaan' => 'aktif', 'judul' => $pakaiRekening ? __('Menunggu transfer') : __('Siap diambil'), 'isi' => $pakaiRekening ? __('Serahkan nota asli ke panitia sebelum uang ditransfer.') : __(':nama mengambil uang. Bawa KTM dan nota asli.', ['nama' => $submission->perwakilan_nama])],
            default => ['keadaan' => 'menunggu', 'judul' => __('Disetujui'), 'isi' => __('Panitia menentukan nominal yang diganti.')],
        };
    }

    $tahap[] = $sudahDibayar
        ? ['keadaan' => 'selesai', 'judul' => __('Sudah dibayar'), 'waktu' => $payment?->dibayar_pada, 'isi' => $pakaiRekening ? __('Uang sudah ditransfer.') : __('Uang sudah diserahkan.')]
        : ['keadaan' => 'menunggu', 'judul' => __('Sudah dibayar'), 'isi' => $pakaiRekening ? __('Bukti transfer tampil di sini.') : __('Tanda terima ditandatangani saat uang diserahkan.')];
@endphp

<div class="grid items-start gap-6 lg:grid-cols-[minmax(0,640px)_358px] lg:grid-rows-[auto_1fr] lg:gap-x-16 lg:gap-y-8">
    <div class="min-w-0 space-y-6 lg:col-start-1 lg:space-y-8">
        <div class="space-y-3">
            <x-status :status="$status" />
            <h1 class="judul-halaman">{{ $judul }}</h1>
            <p class="text-teks-redup">{{ __('Pengajuan :nomor', ['nomor' => $submission->no_bukti]) }}, {{ $group->fullName(__('kelas')) }}</p>
        </div>

        @if ($status === SubmissionStatus::Diajukan)
            <x-pemberitahuan :judul="__('Menunggu pemeriksaan')">{{ __('Selama diperiksa, isi pengajuan tidak bisa diubah.') }}</x-pemberitahuan>
        @elseif ($status === SubmissionStatus::PerluRevisi)
            <x-pemberitahuan jenis="peringatan" :judul="__('Catatan panitia')"><span class="whitespace-pre-line">{{ $submission->catatan }}</span></x-pemberitahuan>
            @unless ($hanyaBaca)
            <a href="#formulir" data-turbo="false" class="tombol tombol-utama w-full lg:w-auto">{{ __('Perbaiki pengajuan') }}</a>
            @endunless
        @elseif ($status === SubmissionStatus::Ditolak)
            <x-pemberitahuan jenis="bahaya" :judul="__('Alasan penolakan')">
                <p class="whitespace-pre-line">{{ $submission->catatan }}</p>
                <p class="mt-2">{{ __('Tidak setuju?') }} <a href="#sanggahan" data-turbo="false" class="font-semibold underline">{{ __('Lihat bagian sanggahan') }}</a>. {{ $kontak }}</p>
            </x-pemberitahuan>
        @elseif ($status === SubmissionStatus::Disetujui)
            @if ($hangus)
                <x-pemberitahuan jenis="bahaya" :judul="__('Dianggap tidak diminta')">
                    {{ __('Reimburse ini tidak diurus sampai :tanggal. Jika ada kendala, sampaikan alasannya ke panitia.', ['tanggal' => $batasHangus]) }} {{ $kontak }}
                </x-pemberitahuan>
            @elseif ($semester->isPaymentLate())
                <x-pemberitahuan jenis="bahaya" :judul="__('Batas pengambilan sudah lewat')">
                    @if ($batasHangus) {{ __('Segera urus sebelum :tanggal berakhir.', ['tanggal' => $batasHangus]) }} @endif
                    {{ $kontak }}
                </x-pemberitahuan>
            @endif

            @unless ($hangus)
            <x-pemberitahuan jenis="sukses" :judul="$pakaiRekening ? __('Pembayaran lewat transfer') : __('Ambil uang sesuai jadwal')">
                <p class="whitespace-pre-line">{{ $semester->jadwal_pengambilan ?? __('Jadwal belum diumumkan') }}</p>
                <p>{{ __('Tempat: :tempat.', ['tempat' => $semester->tempat_pengambilan ?? __('belum diumumkan')]) }}</p>
                <p>{{ __('Batas: :tanggal.', ['tanggal' => DateText::date($semester->paymentDeadline()) ?? __('belum diumumkan')]) }} @if ($batasHangus) {{ __('Lewat :tanggal dianggap tidak diminta.', ['tanggal' => $batasHangus]) }} @endif</p>
                <p>
                    @if ($pakaiRekening)
                        {{ __('Serahkan nota asli ke panitia sebelum uang ditransfer.') }}
                    @else
                        {{ __('Bawa KTM dan nota asli. Jika diwakilkan, pengganti wajib membawa pesan izin.') }}
                    @endif
                </p>
            </x-pemberitahuan>
            @endunless
        @endif

        @if ($payment)
            <section class="kartu space-y-3 p-4 lg:p-6">
                <h2 class="judul-kartu">{{ __('Pembayaran') }}</h2>
                <dl class="space-y-1">
                    <x-rincian :label="__('Nominal')">{{ Rupiah::format($payment->nominal) }}</x-rincian>
                    <x-rincian :label="__('Waktu')">{{ DateText::dateTime($payment->dibayar_pada) }}</x-rincian>
                    @if ($payment->metode === PaymentMethod::Tunai)
                        <x-rincian :label="__('Diambil oleh')">{{ $payment->pengambil_nama }}@if ($payment->is_pengganti) ({{ __('pengganti') }}) @endif</x-rincian>
                    @else
                        <x-rincian :label="__('Ditransfer ke')">{{ $submission->pemilik_rekening }}, {{ $rekening }}</x-rincian>
                    @endif
                </dl>
                <a href="{{ $berkas('bukti') }}" target="_blank" rel="noreferrer" data-turbo="false" class="tombol tombol-biasa">
                    {{ $payment->metode === PaymentMethod::Tunai ? __('Lihat tanda terima') : __('Lihat bukti transfer') }}
                </a>
                <p class="text-teks-redup">{{ __('Ada yang tidak sesuai? Kirim sanggahan di bawah.') }} {{ $kontak }}
                </p>
            </section>
        @endif
    </div>

    <aside class="kartu space-y-6 px-4 py-6 lg:col-start-2 lg:row-span-2 lg:row-start-1">
        <h2 class="judul-kartu">{{ __('Perjalanan pengajuan') }}</h2>
        <x-linimasa :tahap="$tahap" />
    </aside>

    <div class="min-w-0 space-y-6 lg:col-start-1 lg:space-y-8">
        <section class="kartu space-y-3 p-4 lg:p-6">
            <h2 class="judul-kartu">{{ __('Rincian pengajuan') }}</h2>
            <dl class="space-y-1">
                <x-rincian :label="__('Judul poster')">{{ $submission->judul_poster }}</x-rincian>
                <x-rincian :label="__('Nominal nota')">{{ Rupiah::format($submission->nominal_nota) }}</x-rincian>
                @if ($disetujui)
                    @if ($submission->biaya_tidak_diganti > 0)
                        <x-rincian :label="__('Tidak diganti')">{{ Rupiah::format($submission->biaya_tidak_diganti) }}</x-rincian>
                    @endif
                    @if ($submission->approvedLimit() !== null)
                        <x-rincian :label="__('Maksimal diganti saat disetujui')">{{ Rupiah::format($submission->approvedLimit()) }}</x-rincian>
                    @endif
                    <x-rincian :label="__('Nominal disetujui')">{{ $disetujui }}</x-rincian>
                @endif
                <x-rincian :label="__('Cara pembayaran')">{{ $pakaiRekening ? __('Transfer') : __('Tunai') }}</x-rincian>
                @if ($pakaiRekening)
                    <x-rincian :label="__('Rekening tujuan')">{{ $rekening }}</x-rincian>
                @endif
                <x-rincian :label="__('Percetakan')">{{ $submission->percetakan }}</x-rincian>
                <x-rincian :label="__('Tanggal cetak')">{{ DateText::date($submission->tanggal_cetak) }}</x-rincian>
                <x-rincian :label="__('Perwakilan')">{{ $submission->perwakilan_nama }}</x-rincian>
                <x-rincian :label="__('NIM')">{{ $submission->perwakilan_nim }}</x-rincian>
            </dl>
            <div class="flex flex-wrap gap-2">
                <a href="{{ $berkas('nota') }}" target="_blank" rel="noreferrer" data-turbo="false" class="tombol tombol-biasa">{{ __('Lihat foto nota') }}</a>
                <a href="{{ $berkas('poster') }}" target="_blank" rel="noreferrer" data-turbo="false" class="tombol tombol-biasa">{{ __('Lihat foto poster') }}</a>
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
