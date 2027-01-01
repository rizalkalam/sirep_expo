{{-- Hanya di versi Inggris: aturan yang mengikat adalah versi Indonesia. --}}
@if (app()->isLocale('en'))
    <span {{ $attributes->class('block') }}>{{ __('Ini terjemahan. Jika ada perbedaan, versi bahasa Indonesia yang berlaku.') }}</span>
@endif
