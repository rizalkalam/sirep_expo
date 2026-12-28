@php
    use App\Support\Rupiah;
    use App\Support\Terbilang;

    $nominal = $submission->nominal_disetujui;
    $titik = '................................';
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <x-kepala :title="'Tanda terima '.$submission->no_bukti" />
</head>
<body class="bg-white text-black">
    <div class="p-4 print:hidden">
        <button type="button" data-cetak class="tombol tombol-utama">Cetak</button>
    </div>

    {{-- Dua rangkap di satu halaman A4: satu untuk panitia, satu untuk kelompok. --}}
    <main class="mx-auto max-w-[186mm] px-4 print:px-0">
        @foreach (['Rangkap panitia', 'Rangkap kelompok'] as $rangkap)
            <section class="flex h-[134mm] break-inside-avoid flex-col justify-between py-[4mm] text-[11pt] leading-snug not-first:border-t not-first:border-dashed not-first:border-black">
                <div class="flex items-baseline justify-between gap-4">
                    <h1 class="text-[13pt] font-bold text-utama">TANDA TERIMA REIMBURSE POSTER A1</h1>
                    <p class="text-[9pt]">{{ $rangkap }}</p>
                </div>

                <dl class="grid grid-cols-[34mm_1fr] gap-x-2">
                    <dt>No. bukti</dt><dd>: {{ $submission->no_bukti }}</dd>
                    <dt>Kelompok</dt><dd>: {{ $submission->group->fullName() }}@if ($submission->group->angkatan) (angkatan {{ $submission->group->angkatan }})@endif</dd>
                    <dt>Judul poster</dt><dd class="line-clamp-2">: {{ $submission->judul_poster }}</dd>
                </dl>

                <p>Saya yang bertanda tangan di bawah ini:</p>

                <dl class="grid grid-cols-[34mm_1fr] gap-x-2">
                    <dt>Nama</dt><dd>: {{ $isSubstitute ? $titik : $submission->perwakilan_nama }}</dd>
                    <dt>NIM</dt><dd>: {{ $isSubstitute ? $titik : $submission->perwakilan_nim }}</dd>
                </dl>

                <p>mewakili kelompok di atas, telah menerima uang reimburse cetak poster A1 secara lengkap sebesar:</p>

                <dl class="grid grid-cols-[34mm_1fr] gap-x-2">
                    <dt>Nominal</dt><dd class="font-bold">: {{ Rupiah::format($nominal) }}</dd>
                    <dt>Terbilang</dt><dd>: {{ Str::ucfirst(Terbilang::make($nominal)) }} rupiah</dd>
                    <dt>Tanggal dan jam</dt><dd>: {{ $titik }}</dd>
                </dl>

                <p>Kelompok kami tidak akan mengajukan klaim lagi untuk poster yang sama.</p>

                <div class="grid grid-cols-2 gap-8 text-center">
                    <div>
                        <p>Penerima</p>
                        <p class="mt-[16mm]">({{ $isSubstitute ? $titik : $submission->perwakilan_nama }})</p>
                    </div>
                    <div>
                        <p>Panitia</p>
                        <p class="mt-[16mm]">({{ $panitia }})</p>
                    </div>
                </div>
            </section>
        @endforeach
    </main>
</body>
</html>
