@php
    use App\Enums\SubmissionStatus;
    use App\Support\Reimbursement;
    use App\Support\Rupiah;

    $status = $submission->status;
    $biaya = max((int) old('biaya_tidak_diganti', 0), 0);
    $hasil = Rupiah::format(Reimbursement::approvedAmount($submission->nominal_nota, $biaya, $semester->plafon));
    $kartu = 'kartu space-y-6 p-4 lg:p-6';
@endphp

<x-layouts.panitia :title="$submission->no_bukti" :heading="false">
    <div class="mb-6 space-y-2 lg:mb-8">
        <a href="{{ route('panitia.pengajuan.index', $semester->urlQuery()) }}" class="tautan inline-flex min-h-11 items-center gap-2">
            <img src="/images/figma/arrow-left.svg" alt="" width="24" height="24">
            Kembali ke daftar pengajuan
        </a>
        <div class="flex flex-wrap items-center gap-4">
            <h1 class="judul-halaman">{{ $submission->group->nama }}</h1>
            <x-status :status="$status" />
        </div>
        @if ($submission->group->courseLabel())
            <p class="font-semibold">{{ $submission->group->courseLabel() }}</p>
        @endif
        <p class="text-teks-redup">{{ $submission->no_bukti }}, dikirim {{ $submission->created_at->format('d/m/Y H:i') }}</p>
    </div>

    @if ($duplicates->isNotEmpty())
        <x-pemberitahuan jenis="peringatan" judul="Kemungkinan nota sama" role="alert" class="mb-6">
            <p>Nomor nota atau file foto nota cocok dengan pengajuan lain. Periksa sebelum memutuskan.</p>
            <ul class="mt-2 list-inside list-disc">
                @foreach ($duplicates as $duplicate)
                    <li>
                        <a href="{{ route('panitia.pengajuan.show', $duplicate) }}" class="tautan">{{ $duplicate->no_bukti }}</a>
                        @if ($duplicate->group) — {{ $duplicate->group->fullName() }} @endif
                    </li>
                @endforeach
            </ul>
        </x-pemberitahuan>
    @endif

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_358px] lg:gap-8">
        <div class="min-w-0 space-y-6 lg:space-y-8">
            <section class="{{ $kartu }}">
                <h2 class="judul-kartu">Bukti</h2>
                <div class="grid items-start gap-4 sm:grid-cols-2 sm:gap-6">
                    @foreach (['nota' => ['Foto nota', $submission->nota_path], 'poster' => ['Foto poster', $submission->poster_path]] as $jenis => [$label, $path])
                        <figure>
                            <figcaption class="mb-2 text-sm font-semibold">{{ $label }}</figcaption>
                            <a href="{{ route('panitia.pengajuan.berkas', [$submission, $jenis]) }}" target="_blank" rel="noopener" data-turbo="false" class="flex flex-col items-center gap-2 rounded-xl border border-garis-halus bg-latar p-4 text-center">
                                @if (str_ends_with(strtolower((string) $path), '.pdf'))
                                    <img src="/images/figma/document.svg" alt="" width="24" height="24">
                                    <span class="text-sm font-semibold">Berkas PDF</span>
                                @else
                                    <img src="{{ route('panitia.pengajuan.berkas', [$submission, $jenis]) }}" alt="{{ $label }}" class="max-h-96 w-full object-contain">
                                @endif
                                <span class="text-[13px] text-teks-redup">Tekan untuk melihat ukuran penuh</span>
                            </a>
                        </figure>
                    @endforeach
                </div>
            </section>

            <section class="kartu space-y-3 p-4 lg:p-6">
                <h2 class="judul-kartu">Data pengajuan</h2>
                <dl class="space-y-1">
                    <x-rincian label="Kelompok">{{ $submission->group->fullName() }}@if ($submission->group->angkatan) (angkatan {{ $submission->group->angkatan }})@endif</x-rincian>
                    <x-rincian label="Semester">{{ $semester->label() }}</x-rincian>
                    <x-rincian label="Judul poster">{{ $submission->judul_poster }}</x-rincian>
                    <x-rincian label="Percetakan">{{ $submission->percetakan }}</x-rincian>
                    <x-rincian label="Tanggal cetak">{{ $submission->tanggal_cetak->format('d/m/Y') }}</x-rincian>
                    <x-rincian label="Nomor nota">{{ $submission->nomor_nota ?: 'Tidak bernomor' }}</x-rincian>
                    <x-rincian label="Nominal nota">{{ Rupiah::format($submission->nominal_nota) }}</x-rincian>
                    <x-rincian label="Perwakilan">{{ $submission->perwakilan_nama }}</x-rincian>
                    <x-rincian label="NIM">{{ $submission->perwakilan_nim }}</x-rincian>
                    <x-rincian label="WhatsApp">{{ $submission->whatsapp }}</x-rincian>
                    @if ($submission->bank)
                        <x-rincian label="Bank">{{ $submission->bank }}</x-rincian>
                        <x-rincian label="Nomor rekening">{{ $submission->no_rekening }}</x-rincian>
                        <x-rincian label="Pemilik rekening">{{ $submission->pemilik_rekening }}</x-rincian>
                    @endif
                </dl>
            </section>
        </div>

        <aside class="min-w-0">
            @if ($status === SubmissionStatus::Diajukan)
                <section class="{{ $kartu }}">
                    <h2 class="judul-kartu">Hitung nominal</h2>

                    <form method="post" action="{{ route('panitia.pengajuan.setujui', $submission) }}" data-hitung data-nota="{{ $submission->nominal_nota }}" data-plafon="{{ $semester->plafon }}" class="space-y-6">
                        @csrf
                        {{-- Dicocokkan server, supaya nominal yang disetujui sama dengan yang terlihat di layar. --}}
                        <input type="hidden" name="maksimal_diganti" value="{{ $semester->plafon }}">
                        <x-isian name="biaya_tidak_diganti" label="Biaya yang tidak diganti" type="number" min="0" :value="0" hint="Ongkos kirim, jasa desain, bingkai, atau cetak ulang karena salah file." />
                        <dl class="space-y-1">
                            <x-rincian label="Nominal nota">{{ Rupiah::format($submission->nominal_nota) }}</x-rincian>
                            <x-rincian label="Biaya tidak diganti"><span data-biaya>−{{ Rupiah::format($biaya) }}</span></x-rincian>
                            <x-rincian label="Maksimal diganti">{{ Rupiah::format($semester->plafon) }}</x-rincian>
                        </dl>
                        <div class="border-t border-garis-halus pt-4">
                            <p class="text-[13px] text-teks-redup">Nominal disetujui</p>
                            <p data-hasil aria-live="polite" class="judul-halaman">{{ $hasil }}</p>
                        </div>
                        <button class="tombol tombol-utama w-full">Setujui <span data-hasil>{{ $hasil }}</span></button>
                    </form>

                    <div class="space-y-3">
                        @foreach ([
                            ['panitia.pengajuan.minta-revisi', 'Minta revisi', 'Alasan revisi', 'tombol-utama', 'Kirim permintaan revisi', null],
                            ['panitia.pengajuan.tolak', 'Tolak pengajuan', 'Alasan penolakan', 'tombol-bahaya', 'Tolak', 'Tolak pengajuan ini?'],
                        ] as [$route, $ringkas, $label, $gaya, $kirim, $konfirmasi])
                            <details class="group" @if ($errors->has('alasan')) open @endif>
                                <summary class="tombol tombol-biasa w-full list-none group-open:mb-3 [&::-webkit-details-marker]:hidden">{{ $ringkas }}</summary>
                                <form method="post" action="{{ route($route, $submission) }}" class="space-y-3" @if ($konfirmasi) data-turbo-confirm="{{ $konfirmasi }}" @endif>
                                    @csrf
                                    <x-isian name="alasan" :label="$label" type="textarea" required />
                                    <button class="tombol {{ $gaya }} w-full">{{ $kirim }}</button>
                                </form>
                            </details>
                        @endforeach
                    </div>

                    <p class="text-[13px] text-teks-redup">Revisi dan penolakan wajib disertai alasan.</p>
                </section>
            @else
                <section class="{{ $kartu }}">
                    <h2 class="judul-kartu">Keputusan</h2>

                    @if ($submission->nominal_disetujui !== null)
                        <dl class="space-y-1">
                            <x-rincian label="Nominal nota">{{ Rupiah::format($submission->nominal_nota) }}</x-rincian>
                            <x-rincian label="Biaya tidak diganti">{{ Rupiah::format($submission->biaya_tidak_diganti) }}</x-rincian>
                            @if ($submission->approvedLimit() !== null)
                                <x-rincian label="Maksimal diganti saat disetujui">{{ Rupiah::format($submission->approvedLimit()) }}</x-rincian>
                            @endif
                        </dl>
                        <div class="border-t border-garis-halus pt-4">
                            <p class="text-[13px] text-teks-redup">Nominal disetujui</p>
                            <p class="judul-halaman">{{ Rupiah::format($submission->nominal_disetujui) }}</p>
                        </div>
                    @endif

                    @if ($submission->isForfeited())
                        <x-pemberitahuan jenis="peringatan" judul="Dianggap tidak diminta">Tidak diurus sampai {{ $submission->forfeitDeadline()->format('d/m/Y') }}. Masih bisa dibayar dengan alasan.</x-pemberitahuan>
                    @endif

                    @if ($status !== SubmissionStatus::Diajukan && $submission->nominal_disetujui !== null)
                        <a href="{{ route('panitia.pengajuan.bayar', $submission) }}" class="tombol tombol-utama w-full">{{ $status === SubmissionStatus::Disetujui ? 'Buka pembayaran' : 'Lihat pembayaran' }}</a>
                    @endif

                    @if ($status === SubmissionStatus::Disetujui)
                        <form method="post" action="{{ route('panitia.pengajuan.batalkan-persetujuan', $submission) }}" class="space-y-3">
                            @csrf
                            <x-isian name="alasan" label="Alasan" type="textarea" required />
                            <button class="tombol tombol-biasa w-full">Batalkan persetujuan</button>
                        </form>
                    @elseif ($status === SubmissionStatus::Ditolak)
                        <p class="whitespace-pre-line">{{ $submission->catatan }}</p>
                        <form method="post" action="{{ route('panitia.pengajuan.buka-kembali', $submission) }}" class="space-y-3">
                            @csrf
                            <x-isian name="alasan" label="Alasan membuka kembali" type="textarea" required />
                            <button class="tombol tombol-biasa w-full">Buka sebagai perlu revisi</button>
                        </form>
                    @elseif ($status === SubmissionStatus::PerluRevisi)
                        <p class="text-teks-redup">Menunggu kelompok mengirim perbaikan.</p>
                        <p class="whitespace-pre-line">{{ $submission->catatan }}</p>
                    @endif
                </section>
            @endif
        </aside>
    </div>

    @if ($submission->disputes->isNotEmpty())
        <section id="sanggahan" class="{{ $kartu }} mt-6 lg:mt-8">
            <h2 class="judul-kartu">Sanggahan</h2>
            @foreach ($submission->disputes as $dispute)
                <x-sanggahan :dispute="$dispute" penjawab>
                    @unless ($dispute->dijawab_pada)
                        <form method="post" action="{{ route('panitia.pengajuan.sanggahan', [$submission, $dispute]) }}" class="space-y-3">
                            @csrf
                            <x-isian name="balasan" label="Balasan" type="textarea" rows="4" maxlength="2000" required
                                :hint="'Kelompok melihat balasan ini di tautannya, dan balasan tidak bisa diubah.'.($status === SubmissionStatus::Ditolak ? ' Jika sanggahan diterima, buka juga pengajuannya lewat Buka sebagai perlu revisi.' : '')" />
                            <button class="tombol tombol-utama">Kirim balasan</button>
                        </form>
                    @endunless
                </x-sanggahan>
            @endforeach
        </section>
    @endif

    @if ($messages)
        <section class="{{ $kartu }} mt-6 lg:mt-8">
            <h2 class="judul-kartu">Pesan WhatsApp</h2>
            @foreach ($messages as $pesan)
                <x-kartu-pesan :pesan="$pesan" :nomor="$submission->whatsapp" />
            @endforeach
            @if ($submission->payment)
                <p class="text-[13px] text-teks-redup">Tombol WhatsApp tidak bisa melampirkan foto. Unduh <a href="{{ route('panitia.pengajuan.berkas', [$submission, 'bukti']) }}" target="_blank" rel="noopener" data-turbo="false" class="tautan text-[13px]">bukti pembayaran</a>, lalu lampirkan sendiri.</p>
            @endif
        </section>
    @endif

    <section class="kartu mt-6 p-4 lg:mt-8 lg:p-6">
        <h2 class="judul-kartu">Riwayat</h2>
        <div class="mt-3 divide-y divide-garis-halus">
            @forelse ($submission->activityLogs as $log)
                <article class="py-3">
                    <div class="flex flex-wrap justify-between gap-2 text-sm">
                        <p class="font-semibold">{{ $log->title() }}{{ $log->user ? ' oleh '.$log->user->name : ' oleh kelompok' }}</p>
                        <time datetime="{{ $log->created_at->toIso8601String() }}" class="text-teks-redup">{{ $log->created_at->format('d/m/Y H:i') }}</time>
                    </div>
                    @if ($log->status_lama !== $log->status_baru)
                        <p class="mt-1 text-sm text-teks-redup">{{ $log->status_lama?->label() ?? 'Baru' }} → {{ $log->status_baru?->label() }}</p>
                    @endif
                    @if ($log->alasan)
                        <p class="mt-1 text-sm">Alasan: {{ $log->alasan }}</p>
                    @endif
                    @if ($log->data['dibayar_penyetuju'] ?? false)
                        <p class="mt-1 text-sm font-semibold">Disetujui dan dibayar oleh orang yang sama.</p>
                    @endif
                    @if ($details = $log->details())
                        <dl class="mt-2 flex flex-wrap gap-x-6 gap-y-1 text-[13px] leading-5">
                            @foreach ($details as $label => $value)
                                <div class="flex min-w-0 gap-1">
                                    <dt class="shrink-0 text-teks-redup">{{ $label }}:</dt>
                                    <dd class="min-w-0 break-words">{{ $value }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    @endif
                </article>
            @empty
                <p class="py-3 text-sm text-teks-redup">Belum ada riwayat.</p>
            @endforelse
        </div>
    </section>
</x-layouts.panitia>
