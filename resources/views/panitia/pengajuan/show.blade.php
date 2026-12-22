<x-layouts.panitia :title="$submission->no_bukti">
    <x-slot:actions>
        <a href="{{ route('panitia.pengajuan.index') }}" class="tombol tombol-biasa">Kembali ke daftar</a>
    </x-slot:actions>

    @if ($duplicates->isNotEmpty())
        <section role="alert" class="mb-4 rounded-lg border border-[#ecca2e] bg-[#fdf3c7] p-4">
            <h2 class="font-semibold text-[#7a4b00]">Kemungkinan nota sama</h2>
            <p class="mt-1 text-sm">Nomor nota atau file foto nota cocok dengan pengajuan lain. Periksa sebelum memutuskan.</p>
            <ul class="mt-2 list-inside list-disc text-sm">
                @foreach ($duplicates as $duplicate)
                    <li>
                        <a href="{{ route('panitia.pengajuan.show', $duplicate) }}" class="tautan">{{ $duplicate->no_bukti }}</a>
                        @if ($duplicate->group) — {{ $duplicate->group->nama }} @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <div class="grid gap-4 lg:grid-cols-3">
        <section class="kartu p-5 lg:col-span-2">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-lg font-semibold">Data pengajuan</h2>
                <x-status :status="$submission->status" />
            </div>

            <dl>
                <x-rincian label="Kelompok">{{ $submission->group->nama }}@if ($submission->group->angkatan) (angkatan {{ $submission->group->angkatan }})@endif</x-rincian>
                <x-rincian label="Judul poster">{{ $submission->judul_poster }}</x-rincian>
                <x-rincian label="Perwakilan">{{ $submission->perwakilan_nama }} — {{ $submission->perwakilan_nim }}</x-rincian>
                <x-rincian label="WhatsApp">{{ $submission->whatsapp }}</x-rincian>
                <x-rincian label="Tanggal cetak">{{ $submission->tanggal_cetak->format('d/m/Y') }}</x-rincian>
                <x-rincian label="Percetakan">{{ $submission->percetakan }}</x-rincian>
                <x-rincian label="Nomor nota">{{ $submission->nomor_nota ?: 'Tidak bernomor' }}</x-rincian>
                <x-rincian label="Nominal nota">Rp{{ number_format($submission->nominal_nota, 0, ',', '.') }}</x-rincian>
                @if ($submission->nominal_disetujui !== null)
                    <x-rincian label="Biaya tidak diganti">Rp{{ number_format($submission->biaya_tidak_diganti, 0, ',', '.') }}</x-rincian>
                    <x-rincian label="Nominal disetujui">Rp{{ number_format($submission->nominal_disetujui, 0, ',', '.') }}</x-rincian>
                @endif
                @if ($submission->bank)
                    <x-rincian label="Bank">{{ $submission->bank }}</x-rincian>
                    <x-rincian label="Nomor rekening">{{ $submission->no_rekening }}</x-rincian>
                    <x-rincian label="Pemilik rekening">{{ $submission->pemilik_rekening }}</x-rincian>
                @endif
            </dl>
        </section>

        <aside class="space-y-4">
            @if ($submission->status === App\Enums\SubmissionStatus::Diajukan)
                <section class="kartu p-5">
                    <h2 class="text-lg font-semibold">Setujui pengajuan</h2>
                    <form method="post" action="{{ route('panitia.pengajuan.setujui', $submission) }}" class="mt-3 space-y-3">
                        @csrf
                        <x-isian name="biaya_tidak_diganti" label="Biaya tidak diganti" type="number" min="0" value="0" hint="Jasa desain, ongkos kirim, bingkai, atau cetak ulang." />
                        <div class="rounded-lg bg-utama-muda p-3">
                            <p class="text-sm text-teks-redup">Nominal hasil hitungan</p>
                            <p data-approved-preview class="mt-1 text-[28px] font-semibold tabular-nums">Rp0</p>
                        </div>
                        <button class="tombol tombol-utama w-full">Setujui</button>
                    </form>
                    <script>
                        document.addEventListener('input', function (event) {
                            if (event.target.name !== 'biaya_tidak_diganti') return;
                            const nota = @json($submission->nominal_nota);
                            const plafon = @json($setting->plafon);
                            const cost = Math.max(Number(event.target.value) || 0, 0);
                            const approved = Math.min(Math.max(nota - cost, 0), plafon);
                            const preview = document.querySelector('[data-approved-preview]');
                            if (preview) preview.textContent = 'Rp' + String(approved).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                        });
                        const initialCost = document.querySelector('[name="biaya_tidak_diganti"]');
                        if (initialCost) {
                            initialCost.dispatchEvent(new InputEvent('input', { bubbles: true }));
                        }
                    </script>
                </section>

                <section class="kartu p-5">
                    <h2 class="text-lg font-semibold">Keputusan lain</h2>
                    <form method="post" action="{{ route('panitia.pengajuan.minta-revisi', $submission) }}" class="mt-3 space-y-3">
                        @csrf
                        <x-isian name="alasan" label="Alasan revisi" type="textarea" />
                        <button class="tombol tombol-biasa w-full">Minta revisi</button>
                    </form>
                    <form method="post" action="{{ route('panitia.pengajuan.tolak', $submission) }}" class="mt-3" data-turbo-confirm="Tolak pengajuan ini?">
                        @csrf
                        <x-isian name="alasan" label="Alasan penolakan" type="textarea" />
                        <button class="tombol w-full text-white" style="background:#a61b1b">Tolak</button>
                    </form>
                </section>
            @endif

            @if ($submission->status === App\Enums\SubmissionStatus::Disetujui)
                <section class="kartu p-5">
                    <h2 class="text-lg font-semibold">Batalkan persetujuan</h2>
                    <form method="post" action="{{ route('panitia.pengajuan.batalkan-persetujuan', $submission) }}" class="mt-3 space-y-3">
                        @csrf
                        <x-isian name="alasan" label="Alasan" type="textarea" />
                        <button class="tautan-bahaya">Batalkan persetujuan</button>
                    </form>
                </section>
            @endif

            @if ($submission->status === App\Enums\SubmissionStatus::Ditolak)
                <section class="kartu p-5">
                    <h2 class="text-lg font-semibold">Buka kembali ditolak</h2>
                    <form method="post" action="{{ route('panitia.pengajuan.buka-kembali', $submission) }}" class="mt-3 space-y-3">
                        @csrf
                        <x-isian name="alasan" label="Alasan" type="textarea" />
                        <button class="tombol tombol-biasa w-full">Buka sebagai perlu revisi</button>
                    </form>
                </section>
            @endif
        </aside>
    </div>

    <section class="kartu mt-4 p-5">
        <h2 class="text-lg font-semibold">Foto bukti</h2>
        <div class="mt-3 grid gap-4 sm:grid-cols-2">
            @foreach (['nota' => 'Foto nota', 'poster' => 'Foto poster'] as $jenis => $label)
                <figure>
                    <figcaption class="mb-2 text-sm font-medium">{{ $label }}</figcaption>
                    <a href="{{ route('panitia.pengajuan.berkas', [$submission, $jenis]) }}" target="_blank" rel="noopener" class="block">
                        <img src="{{ route('panitia.pengajuan.berkas', [$submission, $jenis]) }}" alt="{{ $label }}" class="max-h-96 w-full rounded-lg border border-slate-200 object-contain">
                    </a>
                </figure>
            @endforeach
        </div>
    </section>

    <section class="kartu mt-4 p-5">
        <h2 class="text-lg font-semibold">Riwayat</h2>
        <div class="mt-3 divide-y divide-slate-200">
            @forelse ($submission->activityLogs as $log)
                <article class="py-3">
                    <div class="flex flex-wrap justify-between gap-2 text-sm">
                        <p class="font-medium">{{ $log->aksi }}{{ $log->user ? ' oleh '.$log->user->name : ' oleh kelompok' }}</p>
                        <time datetime="{{ $log->created_at->toIso8601String() }}" class="text-teks-redup">{{ $log->created_at->format('d/m/Y H:i') }}</time>
                    </div>
                    @if ($log->status_lama || $log->status_baru)
                        <p class="mt-1 text-sm text-teks-redup">
                            {{ $log->status_lama?->label() ?? 'Baru' }} → {{ $log->status_baru?->label() }}
                        </p>
                    @endif
                    @if ($log->alasan)
                        <p class="mt-1 text-sm">Alasan: {{ $log->alasan }}</p>
                    @endif
                    @if ($log->data)
                        <p class="mt-1 text-xs text-teks-redup break-words">{{ json_encode($log->data, JSON_UNESCAPED_UNICODE) }}</p>
                    @endif
                </article>
            @empty
                <p class="py-3 text-sm text-teks-redup">Belum ada riwayat.</p>
            @endforelse
        </div>
    </section>
</x-layouts.panitia>
