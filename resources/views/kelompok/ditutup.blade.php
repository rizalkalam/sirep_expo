<x-layouts.publik title="Semester sudah ditutup">
    <div class="mx-auto max-w-[640px] space-y-6">
        <h1 class="judul-halaman">Semester ini sudah ditutup</h1>
        <p>Tautan ini tidak bisa dipakai lagi. Datanya masih disimpan panitia. {{ $kontak ? "Hubungi panitia: {$kontak}." : 'Hubungi panitia.' }}</p>
        <x-tombol-chat class="tombol-biasa lg:w-auto" :kontak="$kontak" pesan="Halo panitia, saya mau bertanya tentang reimburse poster A1 semester lalu." />
    </div>
</x-layouts.publik>
