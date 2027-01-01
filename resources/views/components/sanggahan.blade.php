@props(['dispute', 'penjawab' => false])

{{-- Nama panitia hanya tampil di panel. --}}
<article {{ $attributes->class('space-y-3') }}>
    <div>
        <p class="text-[13px] text-teks-redup">{{ __('Sanggahan kelompok') }}, {{ App\Support\DateText::dateTime($dispute->created_at) }}</p>
        <p class="break-words whitespace-pre-line">{{ $dispute->isi }}</p>
    </div>
    @if ($dispute->dijawab_pada)
        <div class="border-l-4 border-utama pl-4">
            <p class="text-[13px] text-teks-redup">{{ __('Balasan panitia') }}{{ $penjawab ? " ({$dispute->responder->name})" : '' }}, {{ App\Support\DateText::dateTime($dispute->dijawab_pada) }}</p>
            <p class="break-words whitespace-pre-line">{{ $dispute->balasan }}</p>
        </div>
    @endif
    {{ $slot }}
</article>
