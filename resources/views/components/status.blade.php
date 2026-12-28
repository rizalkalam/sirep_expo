@props(['status'])

<span {{ $attributes->class(['inline-block rounded-full px-3 py-1 text-sm leading-5 font-semibold whitespace-nowrap', $status->classes()]) }}>{{ $status->label() }}</span>
