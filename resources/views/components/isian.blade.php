@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null])

<div>
    <label for="{{ $name }}" class="mb-2 block text-sm font-semibold">{{ $label }}</label>

    @if ($type === 'textarea')
        <textarea id="{{ $name }}" name="{{ $name }}" @error($name) aria-invalid="true" @enderror @if ($hint || $errors->has($name)) aria-describedby="{{ $name }}-info" @endif {{ $attributes->class('isian') }}>{{ old($name, $value) }}</textarea>
    @elseif ($type === 'select')
        <select id="{{ $name }}" name="{{ $name }}" @error($name) aria-invalid="true" @enderror {{ $attributes->class('isian') }}>{{ $slot }}</select>
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" @if ($type !== 'password') value="{{ old($name, $value) }}" @endif @error($name) aria-invalid="true" @enderror @if ($hint || $errors->has($name)) aria-describedby="{{ $name }}-info" @endif {{ $attributes->class('isian') }}>
    @endif

    @if ($hint || $errors->has($name))
        <div id="{{ $name }}-info" class="mt-2 text-[13px] leading-5">
            @error($name)
                <p class="text-bahaya">{{ $message }}</p>
            @enderror
            @if ($hint)
                <p class="text-teks-redup">{{ $hint }}</p>
            @endif
        </div>
    @endif
</div>
