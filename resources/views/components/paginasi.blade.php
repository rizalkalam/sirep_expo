@if ($paginator->total() > 0)
    <nav aria-label="Halaman" class="mt-6 flex flex-col gap-4 sm:flex-row sm:items-center">
        <p class="flex-1 text-teks-redup">Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} data</p>

        @if ($paginator->hasPages())
            <div class="flex gap-3">
                @if ($paginator->onFirstPage())
                    <span class="tombol tombol-mati flex-1">Sebelumnya</span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="tombol tombol-biasa flex-1">Sebelumnya</a>
                @endif

                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="tombol tombol-biasa flex-1">Berikutnya</a>
                @else
                    <span class="tombol tombol-mati flex-1">Berikutnya</span>
                @endif
            </div>
        @endif
    </nav>
@endif
