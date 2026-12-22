<x-layouts.panitia title="Akun panitia">
    <x-slot:actions>
        <a href="{{ route('panitia.akun.create') }}" class="tombol tombol-utama">Tambah akun</a>
    </x-slot:actions>

    <div class="kartu overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-200 bg-utama-muda">
                <tr>
                    <th class="px-4 py-3 font-semibold">Nama</th>
                    <th class="px-4 py-3 font-semibold">Peran</th>
                    <th class="px-4 py-3 font-semibold">Status</th>
                    <th class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach ($users as $user)
                    <tr>
                        <td class="px-4 py-3">
                            <span class="block font-medium">{{ $user->name }}</span>
                            <span class="text-teks-redup">{{ $user->email }}</span>
                        </td>
                        <td class="px-4 py-3">{{ $user->role->label() }}</td>
                        <td class="px-4 py-3">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                        <td class="px-4 py-3 text-right"><a href="{{ route('panitia.akun.edit', $user) }}" class="tautan">Ubah</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{ $users->links() }}
</x-layouts.panitia>
