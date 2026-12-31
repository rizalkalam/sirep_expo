@php
    use App\Support\Rupiah;

    $isStale = $today && ($today->kas_seharusnya !== $recap->expectedCash() || $today->tanda_terima_seharusnya !== $recap->receipts);
@endphp

<x-layouts.panitia title="Rekap">
    <x-slot:actions>
        <a href="{{ route('panitia.rekap.ekspor', $semester->urlQuery()) }}" data-turbo="false" class="tombol tombol-biasa">Unduh Excel</a>
    </x-slot:actions>

    <x-pilih-semester :semester="$semester" />

    <div class="grid items-start gap-6 lg:grid-cols-2">
        <section class="kartu p-5">
            <h2 class="judul-kartu mb-3">Kas sekarang</h2>
            <dl>
                <x-rincian label="Kas awal">{{ Rupiah::format($recap->openingCash) }}</x-rincian>
                <x-rincian label="Total tunai">{{ Rupiah::format($recap->cashPaid) }}</x-rincian>
                <x-rincian label="Kas seharusnya"><strong class="text-lg">{{ Rupiah::format($recap->expectedCash()) }}</strong></x-rincian>
                <x-rincian label="Tanda terima seharusnya"><strong class="text-lg">{{ $recap->receipts }}</strong></x-rincian>
            </dl>
            @if ($recap->expectedCash() < 0)
                <x-pemberitahuan jenis="peringatan" judul="Kas seharusnya minus" class="mt-4">Total tunai lebih besar dari kas awal. Periksa kas awal di Pengaturan.</x-pemberitahuan>
            @endif
            <p class="mt-3 text-[13px] leading-5 text-teks-redup">Transfer tidak mengurangi kas dan tidak memakai tanda terima.</p>
        </section>

        <section class="kartu p-5">
            <h2 class="judul-kartu mb-3">Tutup kas {{ today()->format('d/m/Y') }}</h2>
            @if ($isStale)
                <x-pemberitahuan jenis="peringatan" judul="Hitung ulang kas hari ini" class="mb-4">Kas seharusnya berubah setelah kas ditutup pukul {{ $today->updated_at->format('H:i') }}.</x-pemberitahuan>
            @elseif ($today)
                <x-pemberitahuan jenis="sukses" judul="Kas hari ini sudah ditutup" class="mb-4">{{ $today->differenceText() }}. Isi lagi jika perlu dihitung ulang.</x-pemberitahuan>
            @endif
            <form method="post" action="{{ route('panitia.rekap.tutup') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="semester" value="{{ $semester->kode }}">
                <x-isian name="kas_dihitung" label="Uang tunai yang dihitung (rupiah)" type="number" inputmode="numeric" min="0" max="1000000000" required />
                <x-isian name="tanda_terima_dihitung" label="Jumlah tanda terima yang dihitung" type="number" inputmode="numeric" min="0" max="100000" required
                    hint="Rangkap yang disimpan panitia sejak hari pertama, satu untuk setiap pembayaran tunai." />
                <x-isian name="catatan" label="Catatan" type="textarea" rows="3" maxlength="1000" hint="Wajib diisi jika ada selisih." />
                <button class="tombol tombol-utama w-full sm:w-auto">{{ $today ? 'Simpan hitungan ulang' : 'Tutup kas' }}</button>
            </form>
        </section>
    </div>

    <h2 class="judul-kartu mt-8 mb-3">Riwayat tutup kas</h2>
    <ul class="space-y-3">
        @forelse ($closings as $closing)
            <li class="kartu p-4 lg:p-6">
                <div class="flex flex-wrap items-start justify-between gap-x-3 gap-y-1">
                    <p class="text-lg font-semibold">{{ $closing->tanggal->format('d/m/Y') }}</p>
                    <p @class(['text-sm leading-7 font-semibold', 'text-[#00664a]' => $closing->isBalanced(), 'text-bahaya' => ! $closing->isBalanced()])>{{ $closing->differenceText() }}</p>
                </div>
                <dl class="mt-2 grid gap-x-12 md:grid-cols-2">
                    <x-rincian label="Kas seharusnya">{{ Rupiah::format($closing->kas_seharusnya) }}</x-rincian>
                    <x-rincian label="Tanda terima seharusnya">{{ $closing->tanda_terima_seharusnya }}</x-rincian>
                    <x-rincian label="Kas dihitung">{{ Rupiah::format($closing->kas_dihitung) }}</x-rincian>
                    <x-rincian label="Tanda terima dihitung">{{ $closing->tanda_terima_dihitung }}</x-rincian>
                </dl>
                @if ($closing->catatan)
                    <p class="mt-2 break-words whitespace-pre-line">Catatan: {{ $closing->catatan }}</p>
                @endif
                <p class="mt-2 text-[13px] break-words text-teks-redup">{{ $closing->closer->name }}, {{ $closing->updated_at->format('d/m/Y H:i') }}</p>

                @if ($earlierCounts->get($closing->id)?->isNotEmpty())
                    <details class="mt-2">
                        <summary class="tautan flex min-h-11 items-center">Hitungan sebelumnya</summary>
                        <ul class="divide-y divide-garis-halus border-t border-garis-halus">
                            @foreach ($earlierCounts->get($closing->id) as $log)
                                <li class="py-3">
                                    <p class="text-[13px] text-teks-redup">{{ $log->user->name }}, {{ $log->created_at->format('d/m/Y H:i') }}</p>
                                    <dl class="grid gap-x-12 md:grid-cols-2">
                                        @foreach ($log->details() as $label => $value)
                                            <x-rincian :label="$label">{{ $value }}</x-rincian>
                                        @endforeach
                                    </dl>
                                    @if ($log->alasan)
                                        <p class="break-words whitespace-pre-line">Catatan: {{ $log->alasan }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </details>
                @endif
            </li>
        @empty
            <li class="kartu px-4 py-10 text-center font-semibold">Kas belum pernah ditutup.</li>
        @endforelse
    </ul>

    {{ $closings->links() }}
</x-layouts.panitia>
