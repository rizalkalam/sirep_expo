<x-layouts.panitia title="Dasbor">
    <ul class="grid grid-cols-2 gap-4 md:grid-cols-3">
        @foreach ($statuses as $status)
            <li>
                <a href="{{ route('panitia.pengajuan.index', ['status' => $status->value]) }}" class="kartu kartu-tautan">
                    <x-status :status="$status" />
                    <span class="mt-3 block text-3xl font-semibold">{{ $counts[$status->value] ?? 0 }}</span>
                    <span class="mt-1 block text-[13px] text-teks-redup">Lihat daftar</span>
                </a>
            </li>
        @endforeach
        <li>
            <a href="{{ route('panitia.sanggahan') }}" class="kartu kartu-tautan">
                <span class="block py-1 text-sm leading-5 font-semibold text-teks-redup">Sanggahan belum dijawab</span>
                <span class="mt-3 block text-3xl font-semibold">{{ $openDisputes }}</span>
                <span class="mt-1 block text-[13px] text-teks-redup">Lihat daftar</span>
            </a>
        </li>
        <li>
            {{-- Daftar kelompok hanya bisa dibuka admin. --}}
            @can('viewAny', App\Models\Group::class)
                <a href="{{ route('panitia.kelompok.index', ['pengajuan' => 'belum']) }}" class="kartu kartu-tautan">
                    <span class="block py-1 text-sm leading-5 font-semibold text-teks-redup">Belum mengajukan</span>
                    <span class="mt-3 block text-3xl font-semibold">{{ $notSubmitted }}</span>
                    <span class="mt-1 block text-[13px] text-teks-redup">Lihat daftar</span>
                </a>
            @else
                <div class="kartu h-full p-4">
                    <span class="block py-1 text-sm leading-5 font-semibold text-teks-redup">Belum mengajukan</span>
                    <span class="mt-3 block text-3xl font-semibold">{{ $notSubmitted }}</span>
                </div>
            @endcan
        </li>
    </ul>
</x-layouts.panitia>
