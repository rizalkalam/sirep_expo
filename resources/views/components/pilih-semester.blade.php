@props(['semester'])

{{-- Tampil setelah ada lebih dari satu semester. --}}
@php($pilihan = App\Models\Semester::query()->orderByDesc('kode')->get())

@if ($pilihan->count() > 1)
    <div class="mb-6 space-y-3">
        <form method="get" class="flex flex-wrap items-center gap-2">
            <label for="semester" class="text-sm font-semibold">Semester</label>
            <select id="semester" name="semester" class="isian w-auto">
                @foreach ($pilihan as $item)
                    <option value="{{ $item->isActive() ? '' : $item->kode }}" @selected($item->is($semester))>{{ $item->label() }}{{ $item->isActive() ? ' (aktif)' : '' }}</option>
                @endforeach
            </select>
            <button class="tombol tombol-biasa">Tampilkan</button>
        </form>
        @unless ($semester->isActive())
            <x-pemberitahuan judul="Anda melihat semester lama">{{ $semester->label() }}, berakhir {{ $semester->berakhir_pada->format('d/m/Y') }}. <a href="{{ url()->current() }}" class="font-semibold underline">Kembali ke semester aktif</a></x-pemberitahuan>
        @endunless
    </div>
@endif
