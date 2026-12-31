@props(['semester'])

<ul {{ $attributes->class('list-disc space-y-1 pl-5 text-sm') }}>
    <li>Satu kelompok hanya bisa mengajukan dan dibayar satu kali.</li>
    <li>
        Yang diganti adalah biaya cetak satu poster A1,
        @if ($semester->plafon > 0)
            maksimal <strong>{{ App\Support\Rupiah::format($semester->plafon) }}</strong> per kelompok.
        @else
            dengan batas maksimal yang akan diumumkan.
        @endif
    </li>
    <li>Jasa desain, ongkos kirim, bingkai, dan cetak ulang karena salah file tidak diganti.</li>
    <li>Simpan nota asli. Nota asli diserahkan saat pembayaran dan dicap SUDAH DIREIMBURSE.</li>
    <li>Reimburse yang tidak diurus sampai {{ App\Models\Semester::FORFEIT_DAYS }} hari setelah batas pengambilan dianggap tidak diminta.</li>
    @if ($semester->metode_bayar !== App\Enums\PaymentMethodOption::Transfer)
        <li>Pengambilan tunai oleh perwakilan terdaftar dengan membawa KTM. Jika diwakilkan, pengganti wajib membawa pesan izin.</li>
    @endif
</ul>
