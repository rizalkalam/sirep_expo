<x-layouts.panitia title="Dasbor">
    <dl class="grid grid-cols-2 gap-4 md:grid-cols-3">
        @foreach ($statuses as $status)
            <div class="kartu p-4">
                <dt><x-status :status="$status" /></dt>
                <dd class="mt-3 text-3xl font-semibold">{{ $counts[$status->value] ?? 0 }}</dd>
            </div>
        @endforeach
        <div class="kartu p-4">
            <dt class="py-1 text-xs font-medium text-teks-redup">Belum mengajukan</dt>
            <dd class="mt-3 text-3xl font-semibold">{{ $notSubmitted }}</dd>
        </div>
    </dl>
</x-layouts.panitia>
