@props(['tahap'])

<ol>
    @foreach ($tahap as $langkah)
        <li class="flex gap-3" @if ($langkah['keadaan'] === 'aktif') aria-current="step" @endif>
            <div class="flex flex-col items-center" aria-hidden="true">
                @switch($langkah['keadaan'])
                    @case('selesai')
                        <span class="flex size-8 items-center justify-center rounded-full bg-utama"><img src="/images/figma/check.svg" alt="" width="24" height="24"></span>
                        @break
                    @case('aktif')
                        <img src="/images/figma/penanda-aktif.svg" alt="" width="32" height="32">
                        @break
                    @case('revisi')
                        <span class="flex size-8 items-center justify-center rounded-full bg-[#f4d35e]"><img src="/images/figma/exclamation-penanda.svg" alt="" width="24" height="24"></span>
                        @break
                    @case('ditolak')
                        <span class="flex size-8 items-center justify-center rounded-full bg-[#fde7e9]"><img src="/images/figma/exclamation-penanda.svg" alt="" width="24" height="24"></span>
                        @break
                    @default
                        <span class="size-8 rounded-full border border-garis bg-white"></span>
                @endswitch

                @unless ($loop->last)
                    <span class="w-0.5 flex-1 {{ $langkah['keadaan'] === 'selesai' ? 'bg-utama' : 'bg-garis-halus' }}"></span>
                @endunless
            </div>
            <div @class(['min-w-0 flex-1 space-y-1 pt-1 pb-6', 'text-teks-redup' => $langkah['keadaan'] === 'menunggu'])>
                <p class="text-sm font-semibold">{{ $langkah['judul'] }}</p>
                @if ($langkah['waktu'] ?? null)
                    <p class="text-[13px] leading-5 text-teks-redup">{{ App\Support\DateText::dateTime($langkah['waktu']) }}</p>
                @endif
                <p class="break-words">{{ $langkah['isi'] }}</p>
            </div>
        </li>
    @endforeach
</ol>
