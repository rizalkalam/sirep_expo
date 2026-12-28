@props(['jenis' => 'info', 'judul', 'ikon' => null])

@php
    [$latar, $bawaan] = [
        'info' => ['bg-[#c1ebe9]', null],
        'sukses' => ['bg-[#d9f7ed]', 'check-circle'],
        'peringatan' => ['bg-[#f2f7a0]', 'exclamation'],
        'bahaya' => ['bg-[#fde7e9]', 'exclamation'],
    ][$jenis];
    $ikon ??= $bawaan;
@endphp

<div {{ $attributes->class(['flex items-start gap-3 rounded-xl p-4', $latar]) }}>
    @if ($ikon)
        <img src="/images/figma/{{ $ikon }}.svg" alt="" width="24" height="24" class="shrink-0">
    @endif
    <div class="min-w-0 flex-1 space-y-1">
        <p class="text-sm font-semibold">{{ $judul }}</p>
        <div class="text-base break-words">{{ $slot }}</div>
    </div>
</div>
