@php($belum = 'Belum diumumkan')

<x-layouts.publik title="Aturan reimburse">
    <div class="mx-auto max-w-[640px] space-y-6">
    <h1 class="judul-halaman">Reimburse cetak poster A1</h1>

    <p class="rounded-lg bg-utama-muda px-4 py-3 text-sm">
        Pengajuan dilakukan lewat tautan khusus yang dikirim panitia ke setiap kelompok. Belum menerima tautan? Hubungi panitia.
    </p>

    <x-tombol-chat class="tombol-utama" :kontak="$setting->kontak" pesan="Halo panitia, saya belum menerima tautan reimburse poster A1.
Mata kuliah:
Kelas:
Angkatan:
Nama kelompok:
Nama perwakilan:
NIM perwakilan:
Mohon dikirimkan tautannya. Terima kasih." />

    <section class="kartu p-5">
        <h2 class="mb-3 text-lg font-semibold">Aturan</h2>
        <x-aturan :setting="$setting" />
    </section>

    <section class="kartu p-5">
        <h2 class="mb-1 text-lg font-semibold">Jadwal dan tempat</h2>
        <dl class="space-y-1">
            <x-rincian label="Maksimal diganti per kelompok">{{ $setting->plafon > 0 ? App\Support\Rupiah::format($setting->plafon) : $belum }}</x-rincian>
            <x-rincian label="Metode bayar">{{ $setting->metode_bayar === App\Enums\PaymentMethodOption::Keduanya ? 'Tunai atau transfer' : $setting->metode_bayar->label() }}</x-rincian>
            <x-rincian label="Batas pengajuan">{{ $setting->batas_pengajuan?->format('d/m/Y') ?? $belum }}</x-rincian>
            <x-rincian label="Jadwal pengambilan"><span class="whitespace-pre-line">{{ $setting->jadwal_pengambilan ?? $belum }}</span></x-rincian>
            <x-rincian label="Tempat">{{ $setting->tempat_pengambilan ?? $belum }}</x-rincian>
            <x-rincian label="Batas pengambilan">{{ $setting->batas_pengambilan?->format('d/m/Y') ?? $belum }}</x-rincian>
            <x-rincian label="Batas sanggahan">{{ $setting->batas_sanggahan?->format('d/m/Y') ?? $belum }}</x-rincian>
            <x-rincian label="Kontak panitia">{{ $setting->kontak ?? $belum }}</x-rincian>
        </dl>
    </section>
    </div>
</x-layouts.publik>
