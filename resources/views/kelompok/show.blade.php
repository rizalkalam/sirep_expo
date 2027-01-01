@php
    use App\Support\DateText;

    $kontak = $semester->kontak ? __('Hubungi panitia: :kontak.', ['kontak' => $semester->kontak]) : __('Hubungi panitia.');
    $mataKuliah = $group->courseLabel(__('kelas'));
    $hanyaBaca = $semester->isReadOnly();
    $ditutup = ! $submission && $semester->isPast('batas_pengajuan');
    $tanpaPerwakilan = ! $submission && ! $ditutup && (blank($group->perwakilan_nama) || blank($group->perwakilan_nim));
    $bolehAjukan = ! $submission && ! $hanyaBaca && ! $ditutup && ! $tanpaPerwakilan;
@endphp

<x-layouts.publik :title="$group->nama" :kelompok="$group->nama">
    <x-pesan />

    @if ($hanyaBaca)
        <x-pemberitahuan jenis="peringatan" :judul="__('Semester ini sudah ditutup')" class="mb-6">
            {{ __('Halaman ini hanya bisa dibaca sampai :tanggal.', ['tanggal' => DateText::date($semester->berakhir_pada->copy()->addDays(App\Models\Semester::READABLE_DAYS))]) }} {{ $kontak }}
        </x-pemberitahuan>
    @endif

    @if ($errors->any() && ! $errors->has('sanggahan'))
        <x-pemberitahuan jenis="bahaya" :judul="__('Belum terkirim. Periksa isian yang ditandai.')" role="alert" class="mb-6">
            {{ __('Foto perlu dipilih lagi sebelum mengirim ulang.') }}
        </x-pemberitahuan>
    @endif

    @if ($submission)
        @include('kelompok.status')
    @else
        <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,640px)_358px] lg:grid-rows-[auto_1fr] lg:gap-x-16 lg:gap-y-8">
            <div class="space-y-2 lg:col-start-1">
                <h1 class="judul-halaman">{{ __('Ajukan reimburse poster') }}</h1>
                <p class="text-teks-redup">
                    {{ $semester->plafon > 0
                        ? __('Biaya cetak satu poster A1 diganti maksimal :nominal per kelompok.', ['nominal' => App\Support\Rupiah::format($semester->plafon)])
                        : __('Biaya cetak satu poster A1 diganti panitia.') }}
                    @if ($semester->batas_pengajuan) {{ __('Kirim paling lambat :tanggal.', ['tanggal' => DateText::date($semester->batas_pengajuan)]) }} @endif
                </p>
                <p class="text-[13px] leading-5 text-teks-redup">
                    @if ($mataKuliah) {{ $mataKuliah }}. @endif
                    @if ($group->angkatan) {{ __('Angkatan :tahun.', ['tahun' => $group->angkatan]) }} @endif
                    {{ __('Jangan bagikan tautan halaman ini ke orang di luar kelompok.') }}
                </p>
            </div>

            <aside class="kartu space-y-3 p-4 lg:col-start-2 lg:row-span-2 lg:row-start-1 lg:p-6">
                <h2 class="judul-kartu">{{ __('Sebelum mengirim') }}</h2>
                <p class="text-teks-redup">{{ __('Satu kelompok hanya bisa mengajukan satu kali.') }}</p>
                <p class="text-teks-redup">{{ __('Ongkos kirim, jasa desain, bingkai, dan cetak ulang karena salah file tidak diganti.') }}</p>
                <p class="text-teks-redup">{{ __('Simpan nota asli. Nota dibawa saat mengambil uang.') }}</p>
                <details>
                    <summary class="tautan">{{ __('Lihat aturan lengkap') }}</summary>
                    <x-aturan :semester="$semester" class="mt-2" />
                </details>
            </aside>

            <div class="min-w-0 lg:col-start-1">
                @if ($hanyaBaca)
                    <p class="text-teks-redup">{{ __('Kelompok ini tidak mengirim pengajuan.') }}</p>
                @elseif ($ditutup)
                    <x-pemberitahuan jenis="peringatan" :judul="__('Pengajuan sudah ditutup')">
                        {{ __('Batasnya :tanggal.', ['tanggal' => DateText::date($semester->batas_pengajuan)]) }} {{ $kontak }}
                    </x-pemberitahuan>
                @elseif ($tanpaPerwakilan)
                    <x-pemberitahuan jenis="peringatan" :judul="__('Perwakilan belum didaftarkan')">
                        {{ __('Pengajuan bisa dikirim setelah panitia mendaftarkan perwakilan kelompok.') }} {{ $kontak }}
                    </x-pemberitahuan>
                @elseif ($bolehAjukan)
                    @include('kelompok.formulir')
                @endif
            </div>
        </div>
    @endif

    {{-- Pesan tidak memuat tautan rahasia maupun nomor rekening, dan selalu berbahasa Indonesia untuk panitia. --}}
    <x-tombol-chat class="tombol-biasa mt-6 lg:w-auto" :kontak="$semester->kontak"
        :pesan="'Halo panitia, saya dari '.$group->fullName().($group->angkatan ? ' angkatan '.$group->angkatan : '').($submission ? ', nomor bukti '.$submission->no_bukti : '').'. Saya mau bertanya tentang reimburse poster A1.'" />
</x-layouts.publik>
