@props(['title'])

<!DOCTYPE html>
<html lang="id">
<head>
    <x-kepala :title="$title" />
</head>
<body>
    <header class="border-b-4 border-kedua bg-utama text-white">
        <div class="mx-auto flex h-14 max-w-xl items-center px-4">
            <span class="font-semibold">{{ config('app.name') }}</span>
        </div>
    </header>

    <main class="mx-auto max-w-xl space-y-4 px-4 py-6">
        {{ $slot }}
    </main>
</body>
</html>
