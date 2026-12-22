@if ($paginator->hasPages())
    <nav aria-label="Halaman" class="mt-4 flex items-center justify-between gap-4 text-sm">
        @if ($paginator->onFirstPage())
            <span class="text-teks-redup">Sebelumnya</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="tautan">Sebelumnya</a>
        @endif

        <span class="text-teks-redup">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}, total {{ $paginator->total() }}</span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="tautan">Berikutnya</a>
        @else
            <span class="text-teks-redup">Berikutnya</span>
        @endif
    </nav>
@endif
