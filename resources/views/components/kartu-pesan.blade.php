@props(['pesan', 'nomor' => null])

@php($tautan = App\Support\WhatsApp::link($nomor, $pesan->text))

<div {{ $attributes->class('space-y-3') }}>
    <h3 class="font-semibold">{{ $pesan->title }}</h3>

    @if ($pesan->missing)
        <x-pemberitahuan jenis="peringatan" judul="Lengkapi Pengaturan sebelum mengirim">
            Belum diisi: {{ implode(', ', $pesan->missing) }}.
        </x-pemberitahuan>
    @endif

    <p class="rounded-xl border border-garis-halus bg-latar p-4 break-words">{{ $pesan->text }}</p>

    <div class="flex flex-wrap gap-2">
        <button type="button" data-salin="{{ $pesan->text }}" class="tombol tombol-biasa">Salin untuk grup</button>
        @if ($tautan)
            <a href="{{ $tautan }}" target="_blank" rel="noopener noreferrer" data-turbo="false" class="tombol tombol-utama">Kirim ke perwakilan</a>
        @endif
        {{ $slot }}
    </div>
</div>
