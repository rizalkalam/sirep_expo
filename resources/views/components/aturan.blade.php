@props(['semester'])

<ul {{ $attributes->class('list-disc space-y-1 pl-5 text-sm') }}>
    <li>{{ __('Satu kelompok hanya bisa mengajukan dan dibayar satu kali.') }}</li>
    <li>
        @if ($semester->plafon > 0)
            {!! __('Yang diganti adalah biaya cetak satu poster A1, maksimal :nominal per kelompok.', ['nominal' => '<strong>'.e(App\Support\Rupiah::format($semester->plafon)).'</strong>']) !!}
        @else
            {{ __('Yang diganti adalah biaya cetak satu poster A1, dengan batas maksimal yang akan diumumkan.') }}
        @endif
    </li>
    <li>{{ __('Jasa desain, ongkos kirim, bingkai, dan cetak ulang karena salah file tidak diganti.') }}</li>
    <li>{{ __('Simpan nota asli. Nota asli diserahkan saat pembayaran dan dicap SUDAH DIREIMBURSE.') }}</li>
    <li>{{ __('Reimburse yang tidak diurus sampai :hari hari setelah batas pengambilan dianggap tidak diminta.', ['hari' => App\Models\Semester::FORFEIT_DAYS]) }}</li>
    @if ($semester->metode_bayar !== App\Enums\PaymentMethodOption::Transfer)
        <li>{{ __('Pengambilan tunai oleh perwakilan terdaftar dengan membawa KTM. Jika diwakilkan, pengganti wajib membawa pesan izin.') }}</li>
    @endif
</ul>
<x-catatan-terjemahan class="mt-3 text-[13px] leading-5 text-teks-redup" />
