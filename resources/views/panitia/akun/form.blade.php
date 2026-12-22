@php($isSelf = $user->is(auth()->user()))

<x-layouts.panitia :title="$user->exists ? 'Ubah akun' : 'Tambah akun'">
    <form method="post" action="{{ $user->exists ? route('panitia.akun.update', $user) : route('panitia.akun.store') }}" class="kartu max-w-xl space-y-4 p-5">
        @csrf
        @if ($user->exists)
            @method('put')
        @endif

        <x-isian name="name" label="Nama" maxlength="255" :value="$user->name" required />
        <x-isian name="email" label="Email" type="email" maxlength="255" :value="$user->email" autocomplete="off" required />
        <x-isian name="password" label="Kata sandi" type="password" minlength="8" autocomplete="new-password" :required="! $user->exists"
            :hint="$user->exists ? 'Kosongkan jika tidak diganti.' : 'Minimal 8 karakter.'" />

        @if ($isSelf)
            <p class="text-sm text-teks-redup">Peran dan status akun sendiri tidak bisa diubah.</p>
        @else
            <x-isian name="role" label="Peran" type="select">
                @foreach ($roles as $role)
                    <option value="{{ $role->value }}" @selected(old('role', $user->role?->value ?? 'panitia') === $role->value)>{{ $role->label() }}</option>
                @endforeach
            </x-isian>
            <x-isian name="is_active" label="Status akun" type="select">
                <option value="1" @selected(old('is_active', (int) $user->is_active) == 1)>Aktif</option>
                <option value="0" @selected(old('is_active', (int) $user->is_active) == 0)>Nonaktif</option>
            </x-isian>
        @endif

        <div class="flex gap-2">
            <button class="tombol tombol-utama">Simpan</button>
            <a href="{{ route('panitia.akun.index') }}" class="tombol tombol-biasa">Batal</a>
        </div>
    </form>
</x-layouts.panitia>
