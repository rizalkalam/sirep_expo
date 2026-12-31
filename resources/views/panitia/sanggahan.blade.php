<x-layouts.panitia title="Sanggahan">
    <nav aria-label="Saring sanggahan" class="mb-4 flex flex-wrap gap-2 lg:mb-8">
        @foreach ([[null, 'Belum dijawab', $openCount, ! $isAnswered], ['dijawab', 'Sudah dijawab', $answeredCount, $isAnswered]] as [$value, $label, $jumlah, $aktif])
            <a href="{{ route('panitia.sanggahan', array_filter(['status' => $value])) }}" @if ($aktif) aria-current="true" @endif
                class="flex min-h-11 items-center gap-2 rounded-full border border-garis bg-white px-4 text-sm font-semibold aria-[current=true]:border-utama aria-[current=true]:bg-utama aria-[current=true]:text-white">
                {{ $label }} <span class="opacity-70">{{ $jumlah }}</span>
            </a>
        @endforeach
    </nav>

    <ul class="space-y-3">
        @forelse ($disputes as $dispute)
            <li class="kartu space-y-2 p-4 hover:border-utama lg:p-6">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <a href="{{ route('panitia.pengajuan.show', $dispute->submission) }}#sanggahan" class="text-lg font-semibold after:absolute after:inset-0">{{ $dispute->submission->group->nama }}</a>
                        <p class="text-[13px] break-words text-teks-redup">{{ implode(' · ', array_filter([$dispute->submission->no_bukti, $dispute->submission->group->courseLabel(), $dispute->created_at->format('d/m/Y H:i')])) }}</p>
                    </div>
                    <x-status :status="$dispute->submission->status" />
                </div>
                <p class="line-clamp-3 break-words">{{ $dispute->isi }}</p>
            </li>
        @empty
            <li class="kartu px-4 py-10 text-center font-semibold">{{ $isAnswered ? 'Belum ada sanggahan yang dijawab.' : 'Tidak ada sanggahan yang menunggu jawaban.' }}</li>
        @endforelse
    </ul>

    {{ $disputes->links() }}
</x-layouts.panitia>
