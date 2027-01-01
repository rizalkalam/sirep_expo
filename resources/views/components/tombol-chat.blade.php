@props(['kontak', 'pesan'])

@php($tautan = App\Support\WhatsApp::link($kontak, $pesan))

@if ($tautan)
    <a href="{{ $tautan }}" target="_blank" rel="noopener noreferrer" data-turbo="false" {{ $attributes->class('tombol w-full') }}>{{ __('Chat panitia lewat WhatsApp') }}</a>
@endif
