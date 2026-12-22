<!DOCTYPE html>
<html lang="id">
<head>
    <x-kepala title="Masuk" />
</head>
<body>
    <main class="flex min-h-svh items-center justify-center p-4">
        <div class="kartu w-full max-w-md border-t-4 border-t-kedua p-6 sm:p-8">
            <p class="text-sm text-teks-redup">{{ config('app.name') }}</p>
            <h1 class="mb-6 text-2xl font-semibold">Masuk panitia</h1>
            <x-pesan />
            <form method="post" action="{{ route('panitia.login.store') }}" class="space-y-4">
                @csrf
                <x-isian name="email" label="Email" type="email" autocomplete="username" required autofocus />
                <x-isian name="password" label="Kata sandi" type="password" autocomplete="current-password" required />
                <label class="flex min-h-11 items-center gap-2 text-sm">
                    <input type="checkbox" name="ingat" value="1" class="size-5 accent-utama"> Ingat saya
                </label>
                <button class="tombol tombol-utama w-full">Masuk</button>
            </form>
        </div>
    </main>
</body>
</html>
