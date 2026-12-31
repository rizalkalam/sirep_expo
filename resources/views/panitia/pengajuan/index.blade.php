@php
    use App\Enums\SubmissionStatus;
    use App\Support\Rupiah;

    $total = $counts->sum();
    $saringan = [
        ['', 'Semua', $total],
        ['diajukan', 'Diajukan', $counts->get('diajukan', 0)],
        ['perlu_revisi', 'Perlu revisi', $counts->get('perlu_revisi', 0)],
        ['disetujui', 'Disetujui', $counts->get('disetujui', 0)],
        ['dibayar', 'Sudah dibayar', $paidCount],
        ['ditolak', 'Ditolak', $counts->get('ditolak', 0)],
    ];

    // Kartu dasbor membuka satu dari dua status yang tergabung di "Sudah dibayar".
    if (in_array($status, ['sudah_diambil', 'sudah_ditransfer'], true)) {
        $saringan[] = [$status, SubmissionStatus::from($status)->label(), $counts->get($status, 0)];
    }

    $disetujui = fn ($submission) => $submission->nominal_disetujui !== null
        ? Rupiah::format($submission->nominal_disetujui)
        : ($submission->status === SubmissionStatus::Ditolak ? 'Tidak diganti' : 'Belum ada');
@endphp

<x-layouts.panitia title="Pengajuan" :heading="false">
    <div class="mb-6 space-y-4 lg:mb-8">
        <div class="space-y-1">
            <h1 class="judul-halaman">Pengajuan</h1>
            <p class="text-teks-redup">{{ $total }} dari {{ $groupCount }} kelompok sudah mengajukan. {{ $counts->get('diajukan', 0) }} pengajuan menunggu diperiksa.</p>
        </div>
        <form method="get" role="search" class="lg:hidden">
            @unless ($semester->isActive())
                <input type="hidden" name="semester" value="{{ $semester->kode }}">
            @endunless
            @if ($status)
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
            <label for="cari" class="mb-2 block text-sm font-semibold">Cari pengajuan</label>
            <input id="cari" type="search" name="cari" value="{{ $search }}" placeholder="Kelompok, NIM, atau nomor bukti" class="isian">
        </form>
    </div>

    <x-pilih-semester :semester="$semester" />

    <nav aria-label="Saring status" class="mb-4 flex flex-wrap gap-2 lg:mb-8">
        @foreach ($saringan as [$value, $label, $jumlah])
            <a href="{{ route('panitia.pengajuan.index', [...$semester->urlQuery(), ...array_filter(['status' => $value, 'cari' => $search], 'filled')]) }}"
                @if ((string) $status === $value) aria-current="true" @endif
                class="flex min-h-11 items-center gap-2 rounded-full border border-garis bg-white px-4 text-sm font-semibold aria-[current=true]:border-utama aria-[current=true]:bg-utama aria-[current=true]:text-white">
                {{ $label }} <span class="opacity-70">{{ $jumlah }}</span>
            </a>
        @endforeach
    </nav>

    @if ($submissions->isEmpty())
        <div class="kartu px-4 py-10 text-center">
            <p class="font-semibold">Tidak ada pengajuan yang cocok.</p>
            @if ($status || $search !== '')
                <a href="{{ route('panitia.pengajuan.index', $semester->urlQuery()) }}" class="tombol tombol-biasa mt-4">Hapus saringan</a>
            @endif
        </div>
    @else
        <div class="kartu hidden overflow-x-auto xl:block">
            <table class="w-full text-left">
                <thead class="border-b border-garis-halus bg-latar text-sm text-teks-redup">
                    <tr>
                        @foreach (['No. bukti', 'Kelompok', 'Perwakilan', 'Dikirim'] as $kolom)
                            <th class="px-4 py-3 font-semibold first:pl-6">{{ $kolom }}</th>
                        @endforeach
                        <th class="px-4 py-3 text-right font-semibold">Nominal nota</th>
                        <th class="px-4 py-3 text-right font-semibold">Nominal disetujui</th>
                        <th class="px-4 py-3 pr-6 font-semibold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-garis-halus">
                    @foreach ($submissions as $submission)
                        <tr class="relative h-16 hover:bg-latar">
                            <td class="px-4 py-3 pl-6">
                                {{-- Tautan direntangkan supaya seluruh baris bisa ditekan. --}}
                                <a href="{{ route('panitia.pengajuan.show', $submission) }}" class="after:absolute after:inset-0">{{ $submission->no_bukti }}</a>
                                <span class="block max-w-48 truncate text-[13px] text-teks-redup">{{ $submission->judul_poster }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="block whitespace-nowrap">{{ $submission->group->nama }}</span>
                                <span class="block text-[13px] text-teks-redup">{{ $submission->group->courseLabel() }}</span>
                            </td>
                            <td class="px-4 py-3">{{ $submission->perwakilan_nama }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">{{ $submission->created_at->format('d/m/Y') }}</td>
                            <td class="px-4 py-3 text-right">{{ Rupiah::format($submission->nominal_nota) }}</td>
                            <td class="px-4 py-3 text-right">{{ $disetujui($submission) }}</td>
                            <td class="px-4 py-3 pr-6">
                                <x-status :status="$submission->status" />
                                @if ($submission->isForfeited())
                                    <span class="mt-1 block text-[13px] text-bahaya">Dianggap tidak diminta</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <ul class="space-y-3 xl:hidden">
            @foreach ($submissions as $submission)
                <li class="kartu p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('panitia.pengajuan.show', $submission) }}" class="text-lg font-semibold after:absolute after:inset-0">{{ $submission->group->nama }}</a>
                            <p class="text-sm break-words">{{ $submission->group->courseLabel() }}</p>
                            <p class="text-[13px] break-words text-teks-redup">{{ $submission->no_bukti }} · {{ $submission->judul_poster }}</p>
                        </div>
                        <x-status :status="$submission->status" />
                    </div>
                    @if ($submission->isForfeited())
                        <p class="mt-2 text-[13px] text-bahaya">Dianggap tidak diminta</p>
                    @endif
                    <dl class="mt-3 border-t border-garis-halus pt-2">
                        <x-rincian label="Perwakilan">{{ $submission->perwakilan_nama }}</x-rincian>
                        <x-rincian label="Dikirim">{{ $submission->created_at->format('d/m/Y') }}</x-rincian>
                        <x-rincian label="Nominal nota">{{ Rupiah::format($submission->nominal_nota) }}</x-rincian>
                        <x-rincian label="Nominal disetujui"><strong class="text-lg">{{ $disetujui($submission) }}</strong></x-rincian>
                    </dl>
                </li>
            @endforeach
        </ul>
    @endif

    {{ $submissions->links() }}
</x-layouts.panitia>
