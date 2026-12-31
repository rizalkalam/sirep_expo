<x-layouts.panitia title="Kelompok">
    <x-slot:actions>
        <a href="{{ route('panitia.kelompok.tautan', $semester->urlQuery()) }}" data-turbo="false" class="tombol tombol-biasa">Unduh daftar tautan</a>
        <a href="{{ route('panitia.kelompok.impor.create') }}" class="tombol tombol-biasa">Tempel daftar</a>
        <a href="{{ route('panitia.kelompok.create') }}" class="tombol tombol-utama">Tambah kelompok</a>
    </x-slot:actions>

    <x-pilih-semester :semester="$semester" />

    <form method="get" class="mb-4 flex flex-wrap gap-2">
        @unless ($semester->isActive())
            <input type="hidden" name="semester" value="{{ $semester->kode }}">
        @endunless
        <input type="search" name="cari" value="{{ $search }}" placeholder="Kelompok, kelas, perwakilan, atau NIM" aria-label="Cari kelompok" class="isian min-w-0 flex-1 basis-60">
        <select name="mata_kuliah" aria-label="Mata kuliah" class="isian w-auto">
            <option value="">Semua mata kuliah</option>
            @foreach ($courseOptions as $option)
                <option value="{{ $option }}" @selected($option === $mataKuliah)>{{ $option }}</option>
            @endforeach
        </select>
        <select name="angkatan" aria-label="Angkatan" class="isian w-auto">
            <option value="">Semua angkatan</option>
            @foreach ($angkatanOptions as $option)
                <option value="{{ $option }}" @selected($option === $angkatan)>{{ $option }}</option>
            @endforeach
        </select>
        <select name="pengajuan" aria-label="Pengajuan" class="isian w-auto">
            <option value="">Semua pengajuan</option>
            <option value="belum" @selected($pengajuan === 'belum')>Belum mengajukan</option>
            <option value="sudah" @selected($pengajuan === 'sudah')>Sudah mengajukan</option>
        </select>
        <button class="tombol tombol-biasa">Cari</button>
    </form>

    <div class="kartu overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-200 bg-utama-muda">
                <tr>
                    <th class="px-4 py-3 font-semibold">Kelompok</th>
                    <th class="px-4 py-3 font-semibold">Perwakilan</th>
                    <th class="px-4 py-3 font-semibold">Pengajuan</th>
                    <th class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($groups as $group)
                    <tr>
                        <td class="px-4 py-3">
                            <span class="block font-medium">{{ $group->nama }}</span>
                            <span class="block text-teks-redup">{{ $group->courseLabel() ?: 'Mata kuliah belum diisi' }}</span>
                            <span class="text-teks-redup">Angkatan {{ $group->angkatan ?? 'belum diisi' }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="block">{{ $group->perwakilan_nama ?? 'Belum didaftarkan' }}</span>
                            <span class="text-teks-redup">{{ $group->perwakilan_nim }}</span>
                        </td>
                        <td class="px-4 py-3">
                            @if ($group->submission)
                                <x-status :status="$group->submission->status" />
                            @else
                                <span class="text-teks-redup">Belum mengajukan</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-4 whitespace-nowrap">
                                <button type="button" data-salin="{{ $group->link() }}" class="tautan">Salin tautan</button>
                                <a href="{{ route('panitia.kelompok.edit', $group) }}" class="tautan">Ubah</a>
                                <form method="post" action="{{ route('panitia.kelompok.tautan.update', $group) }}" data-turbo-confirm="Ganti tautan {{ $group->fullName() }}? Tautan lama langsung tidak bisa dipakai.">
                                    @csrf
                                    @method('put')
                                    <button class="tautan-bahaya">Ganti tautan</button>
                                </form>
                                @unless ($group->submission)
                                    <form method="post" action="{{ route('panitia.kelompok.destroy', $group) }}" data-turbo-confirm="Hapus {{ $group->fullName() }}?">
                                        @csrf
                                        @method('delete')
                                        <button class="tautan-bahaya">Hapus</button>
                                    </form>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-teks-redup">Tidak ada kelompok yang cocok.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $groups->links() }}
</x-layouts.panitia>
