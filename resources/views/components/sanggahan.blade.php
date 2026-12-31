@props(['dispute', 'penjawab' => false])

{{-- Nama panitia hanya tampil di panel. --}}
<article {{ $attributes->class('space-y-3') }}>
    <div>
        <p class="text-[13px] text-teks-redup">Sanggahan kelompok, {{ $dispute->created_at->format('d/m/Y H:i') }}</p>
        <p class="break-words whitespace-pre-line">{{ $dispute->isi }}</p>
    </div>
    @if ($dispute->dijawab_pada)
        <div class="border-l-4 border-utama pl-4">
            <p class="text-[13px] text-teks-redup">Balasan panitia{{ $penjawab ? " ({$dispute->responder->name})" : '' }}, {{ $dispute->dijawab_pada->format('d/m/Y H:i') }}</p>
            <p class="break-words whitespace-pre-line">{{ $dispute->balasan }}</p>
        </div>
    @endif
    {{ $slot }}
</article>
