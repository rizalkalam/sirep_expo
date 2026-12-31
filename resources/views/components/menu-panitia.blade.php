@props(['linkClass'])

@php
    // Ikon dipakai sebagai mask supaya warnanya mengikuti warna teks menu.
    $items = [
        ['panitia.dasbor', 'panitia.dasbor', 'Dasbor', 'dasbor', true],
        ['panitia.pengajuan.index', 'panitia.pengajuan.*', 'Pengajuan', 'pengajuan', auth()->user()->can('viewAny', App\Models\Submission::class)],
        ['panitia.sanggahan', 'panitia.sanggahan', 'Sanggahan', 'flag', auth()->user()->can('viewAny', App\Models\Submission::class)],
        ['panitia.pesan', 'panitia.pesan', 'Pesan', 'chat-bubble', auth()->user()->can('viewAny', App\Models\Submission::class)],
        ['panitia.rekap.index', 'panitia.rekap.*', 'Rekap', 'chart-bar', auth()->user()->can('closeCash', App\Models\Submission::class)],
        ['panitia.kelompok.index', 'panitia.kelompok.*', 'Kelompok', 'users', auth()->user()->can('viewAny', App\Models\Group::class)],
        ['panitia.akun.index', 'panitia.akun.*', 'Akun panitia', 'user-circle', auth()->user()->can('viewAny', App\Models\User::class)],
        ['panitia.pengaturan.edit', 'panitia.pengaturan.*', 'Pengaturan', 'cog-6-tooth', auth()->user()->can('update', App\Models\Semester::class)],
    ];
@endphp

<nav aria-label="Menu utama" {{ $attributes }}>
    @foreach ($items as [$route, $pattern, $label, $icon, $visible])
        @continue(! $visible)
        <a href="{{ route($route) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif class="{{ $linkClass }}">
            <span aria-hidden="true" class="size-6 shrink-0 bg-current" style="mask: url('/images/figma/nav-{{ $icon }}.svg') center / contain no-repeat"></span>
            {{ $label }}
        </a>
    @endforeach
</nav>
