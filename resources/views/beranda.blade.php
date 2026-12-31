@php($belum = 'Belum diumumkan')

<x-layouts.publik title="Aturan reimburse">
    <div class="mx-auto max-w-[640px] space-y-6">
    <h1 class="judul-halaman">Reimburse cetak poster A1</h1>

    <p class="rounded-lg bg-utama-muda px-4 py-3 text-sm">
        Pengajuan dilakukan lewat tautan khusus yang dikirim panitia ke setiap kelompok. Belum menerima tautan? Hubungi panitia.
    </p>

    <x-tombol-chat class="tombol-utama" :kontak="$semester->kontak" pesan="Halo panitia, saya belum menerima tautan reimburse poster A1.
Mata kuliah:
Kelas:
Angkatan:
Nama kelompok:
Nama perwakilan:
NIM perwakilan:
Mohon dikirimkan tautannya. Terima kasih." />

    <section class="kartu p-5">
        <h2 class="mb-3 text-lg font-semibold">Aturan</h2>
        <x-aturan :semester="$semester" />
    </section>

    <section class="kartu p-5">
        <h2 class="mb-1 text-lg font-semibold">Jadwal dan tempat</h2>
        <dl class="space-y-1">
            <x-rincian label="Maksimal diganti per kelompok">{{ $semester->plafon > 0 ? App\Support\Rupiah::format($semester->plafon) : $belum }}</x-rincian>
            <x-rincian label="Metode bayar">{{ $semester->metode_bayar === App\Enums\PaymentMethodOption::Keduanya ? 'Tunai atau transfer' : $semester->metode_bayar->label() }}</x-rincian>
            <x-rincian label="Batas pengajuan">{{ $semester->batas_pengajuan?->format('d/m/Y') ?? $belum }}</x-rincian>
            <x-rincian label="Jadwal pengambilan"><span class="whitespace-pre-line">{{ $semester->jadwal_pengambilan ?? $belum }}</span></x-rincian>
            <x-rincian label="Tempat">{{ $semester->tempat_pengambilan ?? $belum }}</x-rincian>
            <x-rincian label="Batas pengambilan">{{ $semester->batas_pengambilan?->format('d/m/Y') ?? $belum }}</x-rincian>
            <x-rincian label="Batas sanggahan">{{ $semester->batas_sanggahan?->format('d/m/Y') ?? $belum }}</x-rincian>
            <x-rincian label="Kontak panitia">{{ $semester->kontak ?? $belum }}</x-rincian>
        </dl>
    </section>
    </div>
</x-layouts.publik>
