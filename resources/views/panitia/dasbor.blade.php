@php
    use App\Support\Rupiah;

    $daftar = fn (string $status): string => route('panitia.pengajuan.index', [...$semester->urlQuery(), 'status' => $status]);
    $uang = [
        ['Kas seharusnya', $recap->expectedCash(), 'Lihat rekap', route('panitia.rekap.index', $semester->urlQuery())],
        ['Total tunai', $recap->cashPaid, 'Lihat daftar', $daftar('sudah_diambil')],
        ['Total transfer', $recap->transferPaid, 'Lihat daftar', $daftar('sudah_ditransfer')],
        ['Disetujui, belum dibayar', $recap->unpaid(), 'Lihat daftar', $daftar('disetujui')],
    ];
@endphp

<x-layouts.panitia title="Dasbor">
    <x-pilih-semester :semester="$semester" />

    @foreach ($leftovers as $sisa)
        <x-pemberitahuan jenis="peringatan" :judul="'Belum selesai di '.$sisa['semester']->label()" class="mb-6">
            <p>{{ $sisa['unreviewed'] }} belum diperiksa, {{ $sisa['unpaid'] }} belum dibayar. {{ $sisa['semester']->isPaymentLate() ? 'Tenggatnya sudah lewat, jadi hanya admin yang bisa membayar, dengan alasan.' : 'Bisa dibayar seperti biasa sampai '.$sisa['semester']->paymentDeadline()->format('d/m/Y').'.' }}</p>
            <a href="{{ route('panitia.dasbor', $sisa['semester']->urlQuery()) }}" class="font-semibold underline">Buka semester itu</a>
        </x-pemberitahuan>
    @endforeach

    <h2 class="judul-kartu mb-3">Pengajuan</h2>
    <ul class="grid grid-cols-2 gap-4 md:grid-cols-3">
        @foreach ($recap->statuses as $row)
            <li>
                <a href="{{ $daftar($row['status']->value) }}" class="kartu kartu-tautan">
                    <x-status :status="$row['status']" />
                    <span class="mt-3 block text-3xl font-semibold">{{ $row['count'] }}</span>
                    <span class="mt-1 block font-semibold">{{ Rupiah::format($row['amount']) }}</span>
                    <span class="block text-[13px] text-teks-redup">{{ $row['isApproved'] ? 'Nominal disetujui' : 'Nominal nota' }}</span>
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
                <a href="{{ route('panitia.kelompok.index', [...$semester->urlQuery(), 'pengajuan' => 'belum']) }}" class="kartu kartu-tautan">
                    <span class="block py-1 text-sm leading-5 font-semibold text-teks-redup">Belum mengajukan</span>
                    <span class="mt-3 block text-3xl font-semibold">{{ $recap->notSubmitted }}</span>
                    <span class="mt-1 block text-[13px] text-teks-redup">Lihat daftar</span>
                </a>
            @else
                <div class="kartu h-full p-4">
                    <span class="block py-1 text-sm leading-5 font-semibold text-teks-redup">Belum mengajukan</span>
                    <span class="mt-3 block text-3xl font-semibold">{{ $recap->notSubmitted }}</span>
                </div>
            @endcan
        </li>
    </ul>

    <h2 class="judul-kartu mt-8 mb-3">Uang</h2>
    <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($uang as [$label, $nominal, $ajakan, $url])
            <li>
                <a href="{{ $url }}" class="kartu kartu-tautan">
                    <span class="block text-sm leading-5 font-semibold text-teks-redup">{{ $label }}</span>
                    <span @class(['mt-2 block text-2xl font-semibold', 'text-bahaya' => $nominal < 0])>{{ Rupiah::format($nominal) }}</span>
                    <span class="mt-1 block text-[13px] text-teks-redup">{{ $ajakan }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</x-layouts.panitia>
