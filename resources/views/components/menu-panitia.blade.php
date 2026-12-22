@php
    $items = [
        ['panitia.dasbor', 'panitia.dasbor', 'Dasbor', true],
        ['panitia.pengajuan.index', 'panitia.pengajuan.*', 'Pengajuan', auth()->user()->can('viewAny', App\Models\Submission::class)],
    ];

    foreach ([
        ['panitia.kelompok.index', 'panitia.kelompok.*', 'Kelompok', auth()->user()->can('viewAny', App\Models\Group::class)],
        ['panitia.akun.index', 'panitia.akun.*', 'Akun panitia', auth()->user()->can('viewAny', App\Models\User::class)],
        ['panitia.pengaturan.edit', 'panitia.pengaturan.*', 'Pengaturan', auth()->user()->can('update', App\Models\Setting::class)],
    ] as $item) {
        $items[] = $item;
    }
@endphp

<nav aria-label="Menu utama" {{ $attributes->class('flex flex-col gap-1') }}>
    @foreach ($items as [$route, $pattern, $label, $visible])
        @continue(! $visible)
        <a href="{{ route($route) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif
            class="rounded-lg px-3 py-2.5 text-sm font-medium hover:bg-utama-muda aria-[current=page]:bg-utama aria-[current=page]:text-white">{{ $label }}</a>
    @endforeach
</nav>
