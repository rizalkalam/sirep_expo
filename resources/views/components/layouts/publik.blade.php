@props(['title', 'kelompok' => null])

@php
    $token = request()->route('group')?->token;
    $alamat = $token ? route('kelompok.show', $token) : route('beranda');
@endphp

<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <x-kepala :title="$title" />
</head>
<body>
    <header class="border-b border-garis-halus bg-white">
        <div class="flex items-center justify-between gap-4 px-4 py-2 lg:px-16">
            {{-- Berkas logo lebih besar daripada logonya, jadi dipotong seperti di Figma. --}}
            <span class="relative block h-12 w-[135.2px] shrink-0 overflow-hidden">
                <img src="/images/figma/logo-informatika.png" alt="Program Studi Informatika UII" class="absolute top-[-352.53%] left-0 h-[482.03%] w-[521.05%] max-w-none">
            </span>
            <div class="flex min-w-0 items-center gap-3">
                <span class="min-w-0 text-right text-sm font-semibold break-words">{{ $kelompok ?? config('app.name') }}</span>
                {{-- Tanpa Turbo, karena Turbo memuat tautan saat disentuh kursor dan bahasanya ikut berganti. --}}
                <nav aria-label="{{ __('Bahasa') }}" class="flex shrink-0 overflow-hidden rounded-xl border border-garis"
                    data-peringatan="{{ __('Isian dan foto yang belum dikirim akan hilang. Ganti bahasa?') }}" @if (session()->hasOldInput()) data-belum-terkirim @endif>
                    @foreach (['id' => 'Bahasa Indonesia', 'en' => 'English'] as $kode => $bahasa)
                        <a href="{{ $alamat }}?bahasa={{ $kode }}" lang="{{ $kode }}" data-bahasa data-turbo="false" rel="nofollow" aria-label="{{ strtoupper($kode) }}, {{ $bahasa }}" @if (app()->isLocale($kode)) aria-current="true" @endif
                            class="flex min-h-11 min-w-11 items-center justify-center text-sm font-semibold text-utama -outline-offset-2 hover:bg-utama-muda aria-[current=true]:bg-utama aria-[current=true]:text-white aria-[current=true]:focus-visible:outline-white">{{ strtoupper($kode) }}</a>
                    @endforeach
                </nav>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-[1094px] px-4 py-6 lg:py-12">
        {{ $slot }}
    </main>
</body>
</html>
