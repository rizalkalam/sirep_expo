@props(['label'])

<div class="flex items-start justify-between gap-3 py-1">
    <dt class="text-[13px] leading-6 text-teks-redup">{{ $label }}</dt>
    <dd class="min-w-0 text-right text-base leading-6 break-words">{{ $slot }}</dd>
</div>
