@php($isLocked = $group->isRepresentativeLocked())

<x-layouts.panitia :title="$group->exists ? 'Ubah kelompok' : 'Tambah kelompok'">
    <form method="post" action="{{ $group->exists ? route('panitia.kelompok.update', $group) : route('panitia.kelompok.store') }}" class="kartu max-w-xl space-y-4 p-5">
        @csrf
        @if ($group->exists)
            @method('put')
        @endif

        <x-isian name="mata_kuliah" label="Mata kuliah" maxlength="100" :value="$group->mata_kuliah" required />
        <x-isian name="kelas" label="Kelas" maxlength="20" placeholder="A" :value="$group->kelas" required />
        <x-isian name="angkatan" label="Angkatan" inputmode="numeric" placeholder="2024" :value="$group->angkatan" required />
        <x-isian name="nama" label="Nama kelompok" maxlength="255" :value="$group->nama" required />
        <x-isian name="perwakilan_nama" label="Nama perwakilan" maxlength="255" :value="$group->perwakilan_nama" required :disabled="$isLocked" />
        <x-isian name="perwakilan_nim" label="NIM perwakilan" maxlength="30" :value="$group->perwakilan_nim" required :disabled="$isLocked"
            :hint="$isLocked ? 'Perwakilan terkunci karena kelompok sudah mengajukan. Minta revisi lebih dulu untuk menggantinya.' : 'Harus sama dengan KTM karena dicocokkan saat pengambilan.'" />

        <div class="flex gap-2">
            <button class="tombol tombol-utama">Simpan</button>
            <a href="{{ route('panitia.kelompok.index', $group->semester?->urlQuery() ?? []) }}" class="tombol tombol-biasa">Batal</a>
        </div>
    </form>
</x-layouts.panitia>
