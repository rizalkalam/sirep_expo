<x-layouts.panitia title="Tempel daftar kelompok">
    <form method="post" action="{{ route('panitia.kelompok.impor.store') }}" class="kartu space-y-4 p-5">
        @csrf
        <x-isian name="daftar" label="Satu kelompok per baris: mata kuliah; kelas; angkatan; nama kelompok; nama perwakilan; NIM" type="textarea" rows="10" required
            placeholder="Basis Data; A; 24; Kelompok 1; Budi Santoso; 0123456789" hint="Bisa juga menyalin enam kolom langsung dari Excel." :readonly="$preview !== null" />

        @if ($preview === null)
            <button name="aksi" value="pratinjau" class="tombol tombol-utama">Pratinjau</button>
        @else
            <div class="space-y-4 border-t border-slate-200 pt-4 text-sm">
                <h2 class="text-lg font-semibold">{{ count($preview['new']) }} kelompok akan dibuat</h2>
                @if ($preview['new'] !== [])
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="border-b border-slate-200">
                                <tr>
                                    <th class="py-2 pr-4 font-semibold">Mata kuliah</th>
                                    <th class="py-2 pr-4 font-semibold">Kelas</th>
                                    <th class="py-2 pr-4 font-semibold">Angkatan</th>
                                    <th class="py-2 pr-4 font-semibold">Kelompok</th>
                                    <th class="py-2 pr-4 font-semibold">Perwakilan</th>
                                    <th class="py-2 font-semibold">NIM</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($preview['new'] as $row)
                                    <tr>
                                        <td class="py-1 pr-4">{{ $row['mata_kuliah'] }}</td>
                                        <td class="py-1 pr-4">{{ $row['kelas'] }}</td>
                                        <td class="py-1 pr-4">{{ $row['angkatan'] }}</td>
                                        <td class="py-1 pr-4">{{ $row['nama'] }}</td>
                                        <td class="py-1 pr-4">{{ $row['perwakilan_nama'] }}</td>
                                        <td class="py-1">{{ $row['perwakilan_nim'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @foreach (['skipped' => 'Dilewati karena sudah ada atau ganda', 'invalid' => 'Tidak dibuat karena isinya tidak lengkap'] as $key => $label)
                    @if ($preview[$key] !== [])
                        <div class="rounded-lg bg-[#fdf3c7] px-4 py-3 text-[#7a4b00]">
                            <p class="font-medium">{{ $label }}</p>
                            <ul class="list-disc pl-5">
                                @foreach ($preview[$key] as $line)
                                    <li>{{ $line }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                @endforeach

                <div class="flex gap-2">
                    @if ($preview['new'] !== [])
                        <button name="aksi" value="buat" class="tombol tombol-utama">Buat {{ count($preview['new']) }} kelompok</button>
                    @endif
                    <button name="aksi" value="ubah" class="tombol tombol-biasa">Ubah daftar</button>
                </div>
            </div>
        @endif
    </form>
</x-layouts.panitia>
