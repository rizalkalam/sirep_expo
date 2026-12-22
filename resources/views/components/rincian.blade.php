@props(['label'])

<div class="flex justify-between gap-4 py-2">
    <dt class="shrink-0 text-teks-redup">{{ $label }}</dt>
    <dd class="min-w-0 text-right font-medium break-words">{{ $slot }}</dd>
</div>
