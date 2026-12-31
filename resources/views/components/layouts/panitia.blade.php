@props(['title', 'heading' => true])

@php
    $user = auth()->user();
    $inisial = Str::of($user->name)->explode(' ')->filter()->take(2)->map(fn ($kata) => Str::upper(Str::substr($kata, 0, 1)))->implode('');
    $menu = 'flex w-full items-center gap-3 rounded-xl p-4 font-semibold text-teks-redup hover:bg-utama-muda aria-[current=page]:bg-utama aria-[current=page]:text-white';
    $diDaftar = request()->routeIs('panitia.pengajuan.index');
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <x-kepala :title="$title" />
</head>
<body class="lg:flex">
    {{-- Laptop: sidebar yang tetap terlihat saat halaman digulir. --}}
    <aside class="sticky top-0 hidden h-svh w-60 shrink-0 flex-col gap-12 overflow-y-auto px-4 py-8 lg:flex">
        <a href="{{ route('panitia.dasbor') }}" class="flex items-center gap-3 pl-4">
            {{-- Hanya lambang UII yang diambil dari berkas logo, seperti di Figma. --}}
            <span aria-hidden="true" class="relative block h-12 w-9 shrink-0 overflow-hidden">
                <span class="absolute top-[-12px] left-[-22px] block h-[70.3px] w-[198px] overflow-hidden">
                    <img src="/images/figma/logo-informatika.png" alt="" class="absolute top-[-352.53%] left-0 h-[482.03%] w-[521.05%] max-w-none">
                </span>
            </span>
            <span class="text-xl leading-7 font-semibold">SIREX</span>
        </a>

        <x-menu-panitia class="flex flex-1 flex-col gap-2" :link-class="$menu" />

        <form method="post" action="{{ route('panitia.logout') }}">
            @csrf
            <button class="{{ $menu }} cursor-pointer">
                <span aria-hidden="true" class="size-6 shrink-0 bg-current" style="mask: url('/images/figma/nav-keluar.svg') center / contain no-repeat"></span>
                Keluar
            </button>
        </form>
    </aside>

    {{-- HP: header dengan tombol menu. --}}
    <header class="relative border-b border-garis-halus bg-white lg:hidden">
        <div class="flex min-h-16 items-center gap-4 px-4">
            <a href="{{ route('panitia.dasbor') }}" class="text-lg font-semibold text-utama">SIREX</a>

            <div class="ml-auto min-w-0 text-right leading-5">
                <p class="truncate text-sm font-semibold">{{ $user->name }}</p>
                <p class="text-[13px] text-teks-redup">{{ ucfirst($user->role->value) }}</p>
            </div>

            <details>
                <summary aria-label="Menu" class="flex size-11 cursor-pointer list-none items-center justify-center [&::-webkit-details-marker]:hidden">
                    <img src="/images/figma/bars-3.svg" alt="" width="24" height="24">
                </summary>
                <div class="absolute inset-x-0 top-full z-10 border-b border-garis-halus bg-white p-2">
                    <x-menu-panitia class="flex flex-col gap-1" :link-class="$menu" />
                    <form method="post" action="{{ route('panitia.logout') }}">
                        @csrf
                        <button class="tautan min-h-11 px-4">Keluar</button>
                    </form>
                </div>
            </details>
        </div>
    </header>

    <main class="min-w-0 flex-1 px-4 py-6 lg:p-8">
        {{-- Bar atas laptop: pencarian pengajuan dan profil. --}}
        <div class="mb-8 hidden min-h-12 items-center gap-6 lg:flex">
            @can('viewAny', App\Models\Submission::class)
                <form method="get" action="{{ route('panitia.pengajuan.index') }}" role="search" class="flex min-h-12 flex-1 items-center gap-3">
                    @if ($diDaftar && request()->filled('semester'))
                        <input type="hidden" name="semester" value="{{ request()->string('semester') }}">
                    @endif
                    @if ($diDaftar && request()->filled('status'))
                        <input type="hidden" name="status" value="{{ request()->string('status') }}">
                    @endif
                    <img src="/images/figma/magnifying-glass.svg" alt="" width="24" height="24">
                    <input type="search" name="cari" value="{{ $diDaftar ? request()->string('cari') : '' }}" aria-label="Cari pengajuan" placeholder="Cari kelompok, NIM, atau nomor bukti" class="min-h-12 min-w-0 flex-1 bg-transparent placeholder:text-teks-redup">
                </form>
            @endcan

            <div class="ml-auto flex items-center gap-3">
                <span aria-hidden="true" class="flex size-12 shrink-0 items-center justify-center rounded-full bg-[#c1ebe9] text-sm font-semibold text-utama">{{ $inisial }}</span>
                <div class="leading-5">
                    <p class="text-sm font-semibold">{{ $user->name }}</p>
                    <p class="text-[13px] text-teks-redup">{{ ucfirst($user->role->value) }}</p>
                </div>
            </div>
        </div>

        @if ($heading)
            <div class="mb-6 flex flex-wrap items-center justify-between gap-3 lg:mb-8">
                <h1 class="judul-halaman">{{ $title }}</h1>
                @isset($actions)
                    <div class="flex flex-wrap gap-2">{{ $actions }}</div>
                @endisset
            </div>
        @endif
        <x-pesan />
        {{ $slot }}
    </main>
</body>
</html>
