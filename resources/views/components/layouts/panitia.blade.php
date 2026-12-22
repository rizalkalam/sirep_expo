@props(['title'])

<!DOCTYPE html>
<html lang="id">
<head>
    <x-kepala :title="$title" />
</head>
<body>
    <header class="border-b-4 border-kedua bg-utama text-white">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4">
            <a href="{{ route('panitia.dasbor') }}" class="font-semibold">{{ config('app.name') }}</a>
            <div class="flex items-center gap-4 text-sm">
                <span class="hidden sm:inline">{{ auth()->user()->name }}</span>
                <form method="post" action="{{ route('panitia.logout') }}">
                    @csrf
                    <button class="min-h-11 cursor-pointer font-medium underline-offset-4 hover:underline focus-visible:outline-white">Keluar</button>
                </form>
            </div>
        </div>
    </header>

    <div class="mx-auto max-w-7xl gap-8 px-4 py-6 lg:flex">
        <details class="kartu mb-6 p-2 lg:hidden">
            <summary class="cursor-pointer px-3 py-2 text-sm font-medium">Menu</summary>
            <x-menu-panitia class="mt-2" />
        </details>
        <aside class="hidden w-52 shrink-0 lg:block">
            <x-menu-panitia />
        </aside>

        <main class="min-w-0 flex-1">
            <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-2xl font-semibold">{{ $title }}</h1>
                @isset($actions)
                    <div class="flex flex-wrap gap-2">{{ $actions }}</div>
                @endisset
            </div>
            <x-pesan />
            {{ $slot }}
        </main>
    </div>
</body>
</html>
