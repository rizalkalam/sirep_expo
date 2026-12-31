<x-layouts.panitia title="Pesan">
    <div class="max-w-[640px] space-y-6 lg:space-y-8">
        <section class="kartu p-4 lg:p-6">
            <x-kartu-pesan :pesan="$announcement">
                {{-- Tanpa nomor, WhatsApp meminta memilih grup atau kontak tujuan. --}}
                <a href="https://wa.me/?text={{ rawurlencode($announcement->text) }}" target="_blank" rel="noopener noreferrer" data-turbo="false" class="tombol tombol-utama">Pilih grup di WhatsApp</a>
            </x-kartu-pesan>
        </section>

        <section class="kartu space-y-3 p-4 lg:p-6">
            <h2 class="font-semibold">Pesan untuk satu kelompok</h2>
            <p class="text-teks-redup">Buka pengajuannya. Pesan yang sesuai statusnya sudah terisi di sana.</p>
            <ul class="space-y-2">
                <li><a href="{{ route('panitia.pengajuan.index', ['status' => 'disetujui']) }}" class="tautan inline-flex min-h-11 items-center">Disetujui: jadwal pengambilan ({{ $approvedCount }})</a></li>
                <li><a href="{{ route('panitia.pengajuan.index', ['status' => 'dibayar']) }}" class="tautan inline-flex min-h-11 items-center">Sudah dibayar: konfirmasi dan jawaban klaim ({{ $paidCount }})</a></li>
            </ul>
        </section>
    </div>
</x-layouts.panitia>
