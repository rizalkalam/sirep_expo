@props(['name', 'label', 'cta', 'hint' => null])

<div>
    <p id="{{ $name }}-label" class="mb-2 text-sm font-semibold">{{ $label }}</p>

    {{-- Input menutupi seluruh kotak, jadi area mana pun bisa ditekan. --}}
    <div data-unggah class="relative rounded-xl has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-utama">
        <div data-kosong class="flex flex-col items-center gap-2 rounded-xl border border-dashed border-garis bg-white px-4 py-6 text-center">
            <img src="/images/figma/camera.svg" alt="" width="24" height="24">
            <span class="text-sm font-semibold text-utama">{{ $cta }}</span>
            <span class="text-[13px] leading-5 text-teks-redup">{{ __('JPG, PNG, WebP, atau PDF, maksimal 10 MB') }}</span>
        </div>
        <div data-terisi hidden class="flex items-center gap-3 rounded-xl border border-garis bg-white px-4 py-3">
            <img src="/images/figma/document.svg" alt="" width="24" height="24" class="shrink-0">
            <span class="min-w-0 flex-1 leading-5">
                <span data-nama class="block truncate text-sm font-semibold"></span>
                <span data-ukuran class="block text-[13px] text-teks-redup"></span>
            </span>
            <span class="text-sm font-semibold whitespace-nowrap text-utama">{{ __('Ganti foto') }}</span>
        </div>
        <input type="file" name="{{ $name }}" aria-labelledby="{{ $name }}-label" data-maks="10485760" data-pesan-maks="{{ __('Ukuran file maksimal 10 MB.') }}" @error($name) aria-invalid="true" @enderror {{ $attributes->class('absolute inset-0 size-full cursor-pointer opacity-0') }}>
    </div>

    @error($name)
        <p class="mt-2 text-[13px] leading-5 text-bahaya">{{ $message }}</p>
    @enderror
    @if ($hint)
        <p class="mt-2 text-[13px] leading-5 text-teks-redup">{{ $hint }}</p>
    @endif
</div>
