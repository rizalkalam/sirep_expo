@php
    use App\Models\Semester;

    $hari = fn (int $jumlah): string => today()->addDays($jumlah)->format('d/m/Y');
@endphp

<x-layouts.panitia title="Mulai semester baru">
    <div class="max-w-[640px] space-y-6">
        <section class="kartu p-5">
            <h2 class="judul-kartu mb-3">Sekarang: {{ $semester->label() }}</h2>
            <dl>
                <x-rincian label="Belum diperiksa"><strong class="text-lg">{{ $pending['unreviewed'] }}</strong></x-rincian>
                <x-rincian label="Belum dibayar"><strong class="text-lg">{{ $pending['unpaid'] }}</strong></x-rincian>
                @if ($pending['forfeited'] > 0)
                    <x-rincian label="Dianggap tidak diminta"><strong class="text-lg">{{ $pending['forfeited'] }}</strong></x-rincian>
                @endif
            </dl>
            @if ($pending['unreviewed'] + $pending['unpaid'] > 0)
                <x-pemberitahuan jenis="peringatan" judul="Masih ada yang belum selesai" class="mt-4">Sebaiknya selesaikan dulu. Setelah semester berganti, waktunya terbatas.</x-pemberitahuan>
            @endif
        </section>

        <section class="kartu p-5">
            <h2 class="judul-kartu mb-3">Yang terjadi jika dimulai hari ini</h2>
            <ul class="list-disc space-y-2 pl-5">
                <li>Pengaturan disalin ke semester baru dan bisa diubah. Tanggal yang sudah lewat dikosongkan.</li>
                <li>Daftar kelompok semester baru kosong. Kelompok baru mendapat tautan baru.</li>
                <li>Data {{ $semester->label() }} tetap tersimpan dan bisa dilihat dari pilihan semester.</li>
                <li>
                    @if ($semester->isPaymentLate())
                        Batas pengambilan {{ $semester->batas_pengambilan->format('d/m/Y') }} sudah lewat dan tidak dibuka lagi. Pengajuan lama hanya bisa dibayar dengan alasan.
                    @else
                        Pengajuan lama bisa dibayar seperti biasa sampai {{ $semester->batas_pengambilan?->format('d/m/Y') ?? $hari(Semester::TRANSITION_DAYS) }}. Setelah itu wajib dengan alasan, dan setelah {{ Semester::FORFEIT_DAYS }} hari dianggap tidak diminta.
                    @endif
                </li>
                <li>Kas setiap semester dihitung terpisah. Sisihkan uang tunai untuk pengajuan lama yang belum dibayar, dan jangan memasukkannya ke kas awal semester baru.</li>
                <li>Tautan kelompok lama berfungsi biasa sampai {{ $hari(Semester::TRANSITION_DAYS) }}, hanya bisa dibaca sampai {{ $hari(Semester::READABLE_DAYS) }}, lalu mati.</li>
            </ul>
        </section>

        <form method="post" action="{{ route('panitia.semester.store') }}" class="kartu space-y-4 p-5">
            @csrf
            <x-isian name="kode" label="Semester baru" type="select">
                @foreach ($choices as $kode => $label)
                    <option value="{{ $kode }}" @selected((int) old('kode') === $kode)>{{ $label }}</option>
                @endforeach
            </x-isian>
            @error('kode')
                <p class="text-[13px] text-bahaya">{{ $message }}</p>
            @enderror
            <div>
                <label class="flex min-h-11 items-start gap-3 py-2">
                    <input type="checkbox" name="konfirmasi" value="1" class="size-6 shrink-0 accent-utama" required>
                    <span>Saya mengerti bahwa semester yang sudah diganti tidak bisa diaktifkan lagi.</span>
                </label>
                @error('konfirmasi')
                    <p class="text-[13px] text-bahaya">{{ $message }}</p>
                @enderror
            </div>
            <div class="flex flex-wrap gap-2">
                <button class="tombol tombol-utama">Mulai semester baru</button>
                <a href="{{ route('panitia.pengaturan.edit') }}" class="tombol tombol-biasa">Batal</a>
            </div>
        </form>
    </div>
</x-layouts.panitia>
