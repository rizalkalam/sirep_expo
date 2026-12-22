@php($kontak = $setting->kontak ? "Hubungi panitia: {$setting->kontak}." : 'Hubungi panitia.')

<x-layouts.publik :title="$group->nama">
    <div>
        <h1 class="text-2xl font-semibold lg:text-3xl">{{ $group->nama }}</h1>
        <p class="text-sm text-teks-redup">
            @if ($group->angkatan) Angkatan {{ $group->angkatan }}. @endif
            Jangan bagikan tautan halaman ini ke orang di luar kelompok.
        </p>
    </div>

    <x-pesan />

    @if ($errors->any())
        <div role="alert" class="rounded-lg bg-[#fde8e8] px-4 py-3 text-sm text-[#a61b1b]">
            <p class="font-medium">Belum terkirim. Periksa isian yang ditandai.</p>
            <p>Foto perlu dipilih lagi sebelum mengirim ulang.</p>
        </div>
    @endif

    @if ($submission)
        @include('kelompok.status')

        @if ($submission->status === App\Enums\SubmissionStatus::PerluRevisi)
            @include('kelompok.formulir')
        @endif
    @elseif ($setting->isPast('batas_pengajuan'))
        <section class="kartu p-5">
            <h2 class="text-lg font-semibold">Pengajuan sudah ditutup</h2>
            <p class="mt-1 text-sm">Batasnya {{ $setting->batas_pengajuan->format('d/m/Y') }}. {{ $kontak }}</p>
        </section>
    @elseif (blank($group->perwakilan_nama) || blank($group->perwakilan_nim))
        <section class="kartu p-5">
            <h2 class="text-lg font-semibold">Perwakilan belum didaftarkan</h2>
            <p class="mt-1 text-sm">Pengajuan bisa dikirim setelah panitia mendaftarkan perwakilan kelompok. {{ $kontak }}</p>
        </section>
    @else
        <section class="kartu p-5">
            <h2 class="mb-3 text-lg font-semibold">Aturan</h2>
            <x-aturan :setting="$setting" />
            @if ($setting->batas_pengajuan)
                <p class="mt-3 text-sm font-medium">Kirim paling lambat {{ $setting->batas_pengajuan->format('d/m/Y') }}.</p>
            @endif
        </section>

        @include('kelompok.formulir')
    @endif
</x-layouts.publik>
