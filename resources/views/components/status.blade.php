@props(['status'])

<span {{ $attributes->class(['inline-block whitespace-nowrap rounded-md px-2 py-1 text-xs font-medium', $status->classes()]) }}>{{ $status->label() }}</span>
