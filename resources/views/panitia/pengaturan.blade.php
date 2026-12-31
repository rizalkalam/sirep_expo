<x-layouts.panitia title="Pengaturan">
    <x-slot:actions>
        <a href="{{ route('panitia.semester.create') }}" class="tombol tombol-biasa">Mulai semester baru</a>
    </x-slot:actions>

    <p class="mb-6 text-teks-redup">Berlaku untuk semester {{ $semester->label() }}.</p>

    <form method="post" action="{{ route('panitia.pengaturan.update') }}" class="space-y-6">
        @csrf
        @method('put')
        <input type="hidden" name="semester" value="{{ $semester->kode }}">

        <section class="kartu p-5">
            <h2 class="mb-4 text-lg font-semibold">Uang</h2>
            <div class="grid gap-4 md:grid-cols-2">
                <x-isian name="plafon" label="Maksimal diganti per kelompok (rupiah)" type="number" min="0" max="1000000000" :value="$semester->plafon" required
                    hint="Berlaku untuk persetujuan berikutnya. Pengajuan yang sudah disetujui atau dibayar tidak berubah." />
                @if ($hasApprovals)
                    <x-isian name="alasan_plafon" label="Alasan mengubah maksimal diganti" maxlength="500"
                        hint="Wajib diisi hanya jika maksimal diganti diubah, karena sudah ada pengajuan yang disetujui." />
                @endif
                <x-isian name="kas_awal" label="Kas awal (rupiah)" type="number" min="0" :value="$semester->kas_awal" required
                    hint="Uang tunai yang disiapkan. Mengubahnya langsung mengubah kas seharusnya di Rekap." />
                @if ($hasCashActivity)
                    <x-isian name="alasan_kas_awal" label="Alasan mengubah kas awal" maxlength="500"
                        hint="Wajib diisi hanya jika kas awal diubah, karena sudah ada pembayaran tunai atau kas sudah pernah ditutup." />
                @endif
                <x-isian name="metode_bayar" label="Metode bayar" type="select">
                    @foreach ($methods as $method)
                        <option value="{{ $method->value }}" @selected(old('metode_bayar', $semester->metode_bayar->value) === $method->value)>{{ $method->label() }}</option>
                    @endforeach
                </x-isian>
            </div>

            @foreach ($changes as $judul => $logs)
                @continue($logs->isEmpty())
                <h3 class="mt-6 text-sm font-semibold">{{ $judul }}</h3>
                <ul class="mt-2 divide-y divide-garis-halus text-sm">
                    @foreach ($logs as $change)
                        @php([$lama, $baru] = array_values($change->details()))
                        <li class="py-2">
                            <p>{{ $lama }} menjadi <strong>{{ $baru }}</strong></p>
                            <p class="text-[13px] break-words text-teks-redup">{{ $change->created_at->format('d/m/Y H:i') }} oleh {{ $change->user->name }}@if ($change->alasan). Alasan: {{ $change->alasan }}@endif</p>
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </section>

        <section class="kartu p-5">
            <h2 class="text-lg font-semibold">Jadwal</h2>
            <p class="mb-4 text-sm text-teks-redup">Batas tanggal berlaku sampai akhir hari tersebut.</p>
            <div class="grid gap-4 md:grid-cols-2">
                <x-isian name="batas_pengajuan" label="Batas pengajuan" type="date" :value="$semester->batas_pengajuan?->format('Y-m-d')" />
                <x-isian name="batas_pengambilan" label="Batas pengambilan" type="date" :value="$semester->batas_pengambilan?->format('Y-m-d')" />
                <x-isian name="batas_sanggahan" label="Batas sanggahan" type="date" :value="$semester->batas_sanggahan?->format('Y-m-d')" />
                <x-isian name="tempat_pengambilan" label="Tempat pengambilan" maxlength="255" :value="$semester->tempat_pengambilan" />
                <x-isian name="jadwal_pengambilan" label="Jadwal pengambilan" type="textarea" rows="3" maxlength="1000" :value="$semester->jadwal_pengambilan" />
                <x-isian name="kontak" label="Kontak panitia" maxlength="255" :value="$semester->kontak" />
            </div>
        </section>

        <button class="tombol tombol-utama">Simpan</button>
    </form>
</x-layouts.panitia>
