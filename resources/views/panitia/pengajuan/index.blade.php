<x-layouts.panitia title="Pengajuan">
    <form method="get" class="mb-4 flex flex-wrap gap-2">
        <input type="search" name="cari" value="{{ $search }}" placeholder="No. bukti, judul, kelompok, atau NIM" aria-label="Cari pengajuan" class="isian min-w-0 flex-1 basis-60">
        <select name="status" aria-label="Status" class="isian w-auto">
            <option value="">Semua status</option>
            @foreach ($statuses as $option)
                <option value="{{ $option->value }}" @selected($option->value === $status)>{{ $option->label() }}</option>
            @endforeach
        </select>
        <button class="tombol tombol-biasa">Cari</button>
    </form>

    <div class="kartu overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-200 bg-utama-muda">
                <tr>
                    <th class="px-4 py-3 font-semibold">Pengajuan</th>
                    <th class="px-4 py-3 font-semibold">Kelompok</th>
                    <th class="px-4 py-3 font-semibold">Status</th>
                    <th class="px-4 py-3 font-semibold text-right">Nominal</th>
                    <th class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($submissions as $submission)
                    <tr>
                        <td class="px-4 py-3">
                            <span class="block font-medium">{{ $submission->no_bukti }}</span>
                            <span class="text-teks-redup">{{ $submission->judul_poster }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="block">{{ $submission->group->nama }}</span>
                            <span class="text-teks-redup">{{ $submission->perwakilan_nama }}</span>
                        </td>
                        <td class="px-4 py-3"><x-status :status="$submission->status" /></td>
                        <td class="px-4 py-3 text-right tabular-nums">
                            Rp{{ number_format($submission->nominal_disetujui ?? $submission->nominal_nota, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('panitia.pengajuan.show', $submission) }}" class="tautan">Lihat</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-teks-redup">Tidak ada pengajuan yang cocok.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $submissions->links() }}
</x-layouts.panitia>
