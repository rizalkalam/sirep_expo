@php
    use App\Support\DateText;

    $belum = __('Belum diumumkan');
@endphp

<x-layouts.publik :title="__('Aturan reimburse')">
    <div class="mx-auto max-w-[640px] space-y-6">
    <h1 class="judul-halaman">{{ __('Reimburse cetak poster A1') }}</h1>

    <p class="rounded-lg bg-utama-muda px-4 py-3 text-sm">
        {{ __('Pengajuan dilakukan lewat tautan khusus yang dikirim panitia ke setiap kelompok. Belum menerima tautan? Hubungi panitia.') }}
    </p>

    {{-- Pesan ke panitia selalu berbahasa Indonesia. --}}
    <x-tombol-chat class="tombol-utama" :kontak="$semester->kontak" pesan="Halo panitia, saya belum menerima tautan reimburse poster A1.
Mata kuliah:
Kelas:
Angkatan:
Nama kelompok:
Nama perwakilan:
NIM perwakilan:
Mohon dikirimkan tautannya. Terima kasih." />

    <section class="kartu p-5">
        <h2 class="mb-3 text-lg font-semibold">{{ __('Aturan') }}</h2>
        <x-aturan :semester="$semester" />
    </section>

    <section class="kartu p-5">
        <h2 class="mb-1 text-lg font-semibold">{{ __('Jadwal dan tempat') }}</h2>
        <dl class="space-y-1">
            <x-rincian :label="__('Maksimal diganti per kelompok')">{{ $semester->plafon > 0 ? App\Support\Rupiah::format($semester->plafon) : $belum }}</x-rincian>
            <x-rincian :label="__('Metode bayar')">{{ $semester->metode_bayar === App\Enums\PaymentMethodOption::Keduanya ? __('Tunai atau transfer') : __($semester->metode_bayar->label()) }}</x-rincian>
            <x-rincian :label="__('Batas pengajuan')">{{ DateText::date($semester->batas_pengajuan) ?? $belum }}</x-rincian>
            <x-rincian :label="__('Jadwal pengambilan')"><span class="whitespace-pre-line">{{ $semester->jadwal_pengambilan ?? $belum }}</span></x-rincian>
            <x-rincian :label="__('Tempat')">{{ $semester->tempat_pengambilan ?? $belum }}</x-rincian>
            <x-rincian :label="__('Batas pengambilan')">{{ DateText::date($semester->batas_pengambilan) ?? $belum }}</x-rincian>
            <x-rincian :label="__('Batas sanggahan')">{{ DateText::date($semester->batas_sanggahan) ?? $belum }}</x-rincian>
            <x-rincian :label="__('Kontak panitia')">{{ $semester->kontak ?? $belum }}</x-rincian>
        </dl>
    </section>
    </div>
</x-layouts.publik>
