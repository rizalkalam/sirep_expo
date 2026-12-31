@php
    use App\Enums\PaymentMethod;
    use App\Enums\SubmissionStatus;
    use App\Support\Rupiah;
    use App\Support\Terbilang;

    $status = $submission->status;
    $payment = $submission->payment;
    $disetujui = $status === SubmissionStatus::Disetujui;
    $bolehMulai = $disetujui && ! $isBlocked && (! $isLate || auth()->user()->can('payLate', $submission));
    $memproses = $bolehMulai && $isMine && $method;
    $nominal = $payment?->nominal ?? $submission->nominal_disetujui;
    $kartu = 'kartu space-y-6 p-4 lg:p-6';
@endphp

<x-layouts.panitia :title="'Bayar '.$submission->no_bukti" :heading="false">
    <div class="mb-6 space-y-2 lg:mb-8">
        <a href="{{ route('panitia.pengajuan.index', [...$semester->urlQuery(), 'status' => 'disetujui']) }}" class="tautan inline-flex min-h-11 items-center gap-2">
            <img src="/images/figma/arrow-left.svg" alt="" width="24" height="24">
            Kembali ke daftar pembayaran
        </a>
        <div class="flex flex-wrap items-center gap-4">
            <h1 class="judul-halaman">{{ $submission->group->nama }}</h1>
            <x-status :status="$status" />
        </div>
        @if ($submission->group->courseLabel())
            <p class="font-semibold">{{ $submission->group->courseLabel() }}</p>
        @endif
        <p class="text-teks-redup">
            <a href="{{ route('panitia.pengajuan.show', $submission) }}" class="hover:underline">{{ $submission->no_bukti }}</a>@if ($submission->approver), disetujui {{ $submission->approver->name }} pada {{ $submission->approved_at->format('d/m/Y H:i') }}@endif
        </p>
    </div>

    @if ($errors->any())
        <x-pemberitahuan jenis="bahaya" judul="Pembayaran belum dicatat" role="alert" class="mb-6">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $galat)
                    <li>{{ $galat }}</li>
                @endforeach
            </ul>
            <p class="mt-2">Pilih foto lagi sebelum menekan Catat pembayaran.</p>
        </x-pemberitahuan>
    @endif

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_358px] lg:gap-8">
        {{-- Di HP nominal tampil lebih dulu, di laptop di kolom kanan. --}}
        @if ($nominal !== null)
            <aside class="kartu space-y-4 p-4 lg:col-start-2 lg:row-start-1 lg:p-6">
                <div class="space-y-1">
                    <p class="text-[13px] text-teks-redup">
                        {{ $payment ? 'Sudah dibayar' : ($method === PaymentMethod::Transfer ? 'Transfer sebesar' : 'Serahkan uang tunai') }}
                    </p>
                    <p class="judul-halaman">{{ Rupiah::format($nominal) }}</p>
                    <p class="text-teks-redup">{{ Str::ucfirst(Terbilang::make($nominal)) }} rupiah</p>
                </div>
                <dl class="space-y-1 border-t border-garis-halus pt-3">
                    <x-rincian label="Perwakilan terdaftar">{{ $submission->perwakilan_nama }}</x-rincian>
                    <x-rincian label="NIM">{{ $submission->perwakilan_nim }}</x-rincian>
                    <x-rincian label="Nominal nota">{{ Rupiah::format($submission->nominal_nota) }}</x-rincian>
                </dl>
                @if ($disetujui)
                    <div class="space-y-2">
                        <a href="{{ route('panitia.pengajuan.tanda-terima', $submission) }}" target="_blank" data-turbo="false" class="tombol tombol-biasa w-full">Cetak tanda terima</a>
                        <a href="{{ route('panitia.pengajuan.tanda-terima', [$submission, 'pengganti' => 1]) }}" target="_blank" data-turbo="false" class="tautan flex min-h-11 items-center justify-center">Cetak untuk pengganti (nama kosong)</a>
                    </div>
                @endif
            </aside>
        @endif

        <div class="min-w-0 space-y-6 lg:col-start-1 lg:row-start-1 lg:space-y-8">
            @if ($payment)
                <x-pemberitahuan jenis="sukses" judul="SUDAH DIBAYAR">
                    <p class="judul-kartu">{{ $payment->dibayar_pada->format('d/m/Y H:i') }}</p>
                    <p>
                        @if ($payment->metode === PaymentMethod::Tunai)
                            Tunai, diambil {{ $payment->pengambil_nama }} ({{ $payment->pengambil_nim }})@if ($payment->is_pengganti) sebagai pengganti @endif.
                        @else
                            Transfer ke {{ $submission->pemilik_rekening }}, {{ $submission->bank }} {{ $submission->no_rekening }}.
                        @endif
                        Dicatat {{ $payment->payer->name }}.
                    </p>
                    @if ($payment->dibayar_oleh === $submission->approved_by)
                        <p class="font-semibold">Disetujui dan dibayar oleh orang yang sama.</p>
                    @endif
                    @if ($payment->alasan_telat)
                        <p>Alasan lewat batas: {{ $payment->alasan_telat }}</p>
                    @endif
                </x-pemberitahuan>

                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('panitia.pengajuan.berkas', [$submission, 'bukti']) }}" target="_blank" rel="noopener" data-turbo="false" class="tombol tombol-biasa">
                        {{ $payment->metode === PaymentMethod::Tunai ? 'Lihat tanda terima' : 'Lihat bukti transfer' }}
                    </a>
                    @if ($payment->izin_path)
                        <a href="{{ route('panitia.pengajuan.berkas', [$submission, 'izin']) }}" target="_blank" rel="noopener" data-turbo="false" class="tombol tombol-biasa">Lihat pesan izin</a>
                    @endif
                </div>

                @can('voidPayment', $submission)
                    <section class="{{ $kartu }}">
                        <h2 class="judul-kartu">Batalkan pencatatan</h2>
                        <form method="post" action="{{ route('panitia.pengajuan.batalkan-pembayaran', $submission) }}" class="space-y-3" data-turbo-confirm="Batalkan pencatatan pembayaran ini?">
                            @csrf
                            <x-isian name="alasan" label="Alasan" type="textarea" hint="Hanya untuk pencatatan yang keliru. Status kembali menjadi Disetujui." required />
                            <button class="tombol tombol-bahaya">Batalkan pencatatan</button>
                        </form>
                    </section>
                @endcan
            @elseif (! $disetujui)
                <x-pemberitahuan jenis="peringatan" judul="BELUM BOLEH DIBAYAR">
                    Status pengajuan ini {{ $status->label() }}. Hanya pengajuan yang disetujui yang bisa dibayar.
                </x-pemberitahuan>
            @elseif ($isBlocked)
                <x-pemberitahuan jenis="bahaya" judul="Anda tidak bisa membayar pengajuan ini">
                    Anda yang menyetujuinya, jadi pembayaran harus dilakukan panitia lain.
                    @if ($isLocked) Sedang diproses oleh {{ $submission->processor->name }}. @endif
                </x-pemberitahuan>
            @elseif (! $bolehMulai)
                <x-pemberitahuan jenis="bahaya" judul="Batas pengambilan sudah lewat">
                    Hanya admin yang bisa mencatat pembayaran ini.
                </x-pemberitahuan>
            @elseif (! $method)
                <x-pemberitahuan jenis="bahaya" judul="Tidak bisa dibayar">
                    Metode yang berlaku hanya transfer, tetapi kelompok ini belum mengisi nomor rekening.
                </x-pemberitahuan>
            @elseif (! $isMine && $isLocked)
                <x-pemberitahuan jenis="peringatan" judul="SEDANG DIPROSES">
                    <p class="judul-kartu">oleh {{ $submission->processor->name }}</p>
                    <p>Jangan serahkan uang. Bisa diambil alih setelah pukul {{ $lockedUntil->format('H:i') }} WIB.</p>
                </x-pemberitahuan>
            @elseif (! $isMine)
                <x-pemberitahuan jenis="sukses" judul="BOLEH DIBAYAR">
                    Tekan Proses bayar sebelum menyerahkan uang, supaya panitia lain tidak membayar kelompok yang sama.
                </x-pemberitahuan>
                <form method="post" action="{{ route('panitia.pengajuan.bayar.mulai', $submission) }}">
                    @csrf
                    <button class="tombol tombol-utama w-full lg:w-auto">Proses bayar</button>
                </form>
            @endif

            @if ($bolehMulai && $isApprover)
                <x-pemberitahuan jenis="peringatan" judul="Anda juga yang menyetujui">
                    Sebagai admin Anda boleh membayarnya. Riwayat akan mencatat bahwa persetujuan dan pembayaran dilakukan orang yang sama.
                </x-pemberitahuan>
            @endif

            @if ($memproses)
                <x-pemberitahuan ikon="information-circle" judul="Anda sedang memproses pengajuan ini">
                    {{ $isLocked
                        ? "Panitia lain tidak bisa membayarnya sampai pukul {$lockedUntil->format('H:i')} WIB."
                        : 'Waktu kunci sudah habis, jadi panitia lain bisa mengambil alih.' }}
                </x-pemberitahuan>

                @if (count($methods) > 1)
                    <nav aria-label="Metode bayar" class="flex gap-2">
                        @foreach ($methods as $pilihan)
                            <a href="{{ route('panitia.pengajuan.bayar', [$submission, 'metode' => $pilihan->value]) }}" @if ($pilihan === $method) aria-current="page" @endif class="tombol {{ $pilihan === $method ? 'tombol-utama' : 'tombol-biasa' }}">{{ $pilihan->label() }}</a>
                        @endforeach
                    </nav>
                @endif

                @if ($method === PaymentMethod::Transfer)
                    <section class="kartu space-y-3 p-4 lg:p-6">
                        <h2 class="judul-kartu">Rekening tujuan</h2>
                        <dl class="space-y-1">
                            <x-rincian label="Bank">{{ $submission->bank }}</x-rincian>
                            <x-rincian label="Nomor rekening">{{ $submission->no_rekening }}</x-rincian>
                            <x-rincian label="Pemilik rekening">{{ $submission->pemilik_rekening }}</x-rincian>
                        </dl>
                        @if ($isNameDifferent)
                            <x-pemberitahuan jenis="peringatan" judul="Nama pemilik rekening berbeda" role="alert">
                                Perwakilan terdaftar {{ $submission->perwakilan_nama }}. Pastikan rekeningnya benar sebelum transfer.
                            </x-pemberitahuan>
                        @endif
                    </section>
                @endif

                <form method="post" action="{{ route('panitia.pengajuan.bayar.catat', $submission) }}" enctype="multipart/form-data" class="space-y-6 lg:space-y-8">
                    @csrf
                    <input type="hidden" name="metode" value="{{ $method->value }}">

                    <section class="kartu space-y-2 p-4 lg:p-6">
                        <h2 class="judul-kartu">{{ $method === PaymentMethod::Tunai ? 'Sebelum menyerahkan uang' : 'Sebelum mentransfer' }}</h2>
                        @foreach ($method === PaymentMethod::Tunai ? [
                            'ktm' => 'KTM cocok dengan nama perwakilan.',
                            'nota_asli' => 'Nota asli diterima dan diberi tanda SUDAH DIREIMBURSE.',
                            'hitung' => 'Penerima sudah menghitung uang di tempat.',
                            'tanda_tangan' => 'Tanda terima ditandatangani dua rangkap.',
                        ] : [
                            'nota_asli' => 'Nota asli diterima dan diberi tanda SUDAH DIREIMBURSE.',
                        ] as $nama => $teks)
                            <div>
                                <label class="flex min-h-11 items-start gap-3 py-3">
                                    <input type="checkbox" name="{{ $nama }}" value="1" class="size-6 shrink-0 accent-utama" required @checked(old($nama))>
                                    <span>{{ $teks }}</span>
                                </label>
                                @error($nama)
                                    <p class="text-[13px] text-bahaya">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach
                    </section>

                    <section class="{{ $kartu }}">
                        <h2 class="judul-kartu">{{ $method === PaymentMethod::Tunai ? 'Bukti pengambilan' : 'Bukti transfer' }}</h2>

                        @if ($method === PaymentMethod::Tunai)
                            <x-isian name="pengambil_nama" label="Nama pengambil" :value="$submission->perwakilan_nama" required />
                            <x-isian name="pengambil_nim" label="NIM pengambil" :value="$submission->perwakilan_nim" hint="Jika bukan perwakilan terdaftar, unggah juga pesan izinnya." required />
                            <label class="flex min-h-11 items-center gap-3">
                                <input type="checkbox" name="is_pengganti" value="1" class="size-6 shrink-0 accent-utama" @checked(old('is_pengganti'))>
                                <span>Diambil oleh pengganti</span>
                            </label>
                            <div data-izin>
                                <x-unggah name="izin" label="Foto pesan izin" cta="Unggah pesan izin" accept="image/jpeg,image/png,image/webp,application/pdf" />
                            </div>
                            <x-unggah name="bukti" label="Foto tanda terima" cta="Ambil foto tanda terima" hint="Tanda tangan penerima dan panitia harus terlihat." accept="image/jpeg,image/png,image/webp,application/pdf" required />
                        @else
                            <x-unggah name="bukti" label="Bukti transfer" cta="Unggah bukti transfer" accept="image/jpeg,image/png,image/webp,application/pdf" required />
                        @endif

                        @if ($isLate)
                            <x-isian name="alasan_telat" label="Alasan lewat batas pengambilan" type="textarea" required />
                        @endif
                    </section>

                    <button class="tombol tombol-utama w-full lg:w-auto">Catat pembayaran</button>
                </form>

                <form method="post" action="{{ route('panitia.pengajuan.bayar.batal', $submission) }}">
                    @csrf
                    <button class="tombol tombol-biasa w-full lg:w-auto">Batal proses</button>
                </form>
            @endif
        </div>
    </div>
</x-layouts.panitia>
