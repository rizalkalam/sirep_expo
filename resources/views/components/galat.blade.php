@props(['title', 'inggris'])

{{-- Halaman galat tidak memakai sesi, karena sebagian muncul sebelum sesi dimulai. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} | {{ config('app.name') }}</title>
    <link rel="stylesheet" href="/fonts/poppins/index.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <main class="mx-auto max-w-xl px-4 py-10">
        <div class="kartu p-5">
            <h1 class="text-2xl font-semibold">{{ $title }}</h1>
            <p class="mt-2 text-sm">{{ $slot }}</p>
            <p lang="en" class="mt-2 text-sm text-teks-redup">{{ $inggris }}</p>
        </div>
    </main>
</body>
</html>
