@php
    use App\Enums\PaymentMethodOption;

    $metodeBayar = $setting->metode_bayar;
    $metode = old('metode', filled($submission?->no_rekening) ? 'transfer' : ($submission ? 'tunai' : null));
    $accept = 'image/jpeg,image/png,image/webp,application/pdf';
    $hintFoto = 'JPG, PNG, WebP, atau PDF, maksimal 10 MB.'.($submission ? ' Kosongkan jika tidak diganti.' : '');
@endphp

<form method="post" action="{{ route($submission ? 'kelompok.update' : 'kelompok.store', $group->token) }}" enctype="multipart/form-data" class="space-y-4">
    @csrf
    @if ($submission)
        @method('put')
    @endif

    <section class="kartu space-y-4 p-5">
        <h2 class="text-lg font-semibold">Perwakilan</h2>
        <dl class="divide-y divide-slate-200 text-sm">
            <x-rincian label="Nama">{{ $group->perwakilan_nama }}</x-rincian>
            <x-rincian label="NIM">{{ $group->perwakilan_nim }}</x-rincian>
        </dl>
        <p class="text-sm text-teks-redup">Didaftarkan panitia. Jika salah, hubungi panitia sebelum mengirim.</p>
        <x-isian name="whatsapp" label="Nomor WhatsApp perwakilan" type="tel" autocomplete="tel" maxlength="20" required :value="$submission?->whatsapp" hint="Contoh: 081234567890" />
    </section>

    <section class="kartu space-y-4 p-5">
        <h2 class="text-lg font-semibold">Poster dan nota</h2>
        <x-isian name="judul_poster" label="Judul poster" maxlength="255" required :value="$submission?->judul_poster" />
        <x-isian name="tanggal_cetak" label="Tanggal cetak" type="date" :max="today()->format('Y-m-d')" required :value="$submission?->tanggal_cetak->format('Y-m-d')" />
        <x-isian name="percetakan" label="Nama percetakan" maxlength="255" required :value="$submission?->percetakan" />
        <x-isian name="nomor_nota" label="Nomor nota" maxlength="100" :value="$submission?->nomor_nota" hint="Kosongkan jika nota tidak bernomor." />
        <x-isian name="nominal_nota" label="Nominal pada nota (rupiah)" inputmode="numeric" required :value="$submission?->nominal_nota" hint="Angka saja, contoh: 85000" />
        <x-isian name="nota" label="Foto nota" type="file" :accept="$accept" data-maks="10485760" :required="! $submission" :hint="$hintFoto" />
        <x-isian name="poster" label="Foto poster yang sudah dicetak" type="file" :accept="$accept" data-maks="10485760" :required="! $submission" :hint="$hintFoto" />
    </section>

    @if ($metodeBayar !== PaymentMethodOption::Tunai)
        <section class="kartu space-y-4 p-5">
            <h2 class="text-lg font-semibold">Penerimaan uang</h2>

            @if ($metodeBayar === PaymentMethodOption::Keduanya)
                <fieldset>
                    <legend class="mb-1 text-sm font-medium">Metode penerimaan</legend>
                    @foreach (['tunai' => 'Ambil tunai', 'transfer' => 'Transfer'] as $value => $label)
                        <label class="flex min-h-11 items-center gap-3">
                            <input type="radio" name="metode" value="{{ $value }}" class="size-5 accent-utama" required @checked($metode === $value)>
                            {{ $label }}
                        </label>
                    @endforeach
                    @error('metode')
                        <p class="text-sm text-[#a61b1b]">{{ $message }}</p>
                    @enderror
                </fieldset>
            @endif

            <div data-rekening class="space-y-4">
                <x-isian name="bank" label="Nama bank atau e-wallet" maxlength="100" :required="$metodeBayar === PaymentMethodOption::Transfer" :value="$submission?->bank" />
                <x-isian name="no_rekening" label="Nomor rekening" inputmode="numeric" maxlength="40" :required="$metodeBayar === PaymentMethodOption::Transfer" :value="$submission?->no_rekening" />
                <x-isian name="pemilik_rekening" label="Nama pemilik rekening" maxlength="255" :required="$metodeBayar === PaymentMethodOption::Transfer" :value="$submission?->pemilik_rekening" />
            </div>
        </section>
    @endif

    <section class="kartu space-y-4 p-5">
        <div>
            <label class="flex items-start gap-3 text-sm">
                <input type="checkbox" name="setuju_aturan" value="1" class="mt-0.5 size-5 shrink-0 accent-utama" required @checked(old('setuju_aturan'))>
                <span>Data ini benar, dan kelompok kami menyetujui aturan reimburse, termasuk tidak mengajukan klaim lagi untuk poster yang sama.</span>
            </label>
            @error('setuju_aturan')
                <p class="mt-1 text-sm text-[#a61b1b]">{{ $message }}</p>
            @enderror
        </div>

        @if ($submission)
            <details class="text-sm">
                <summary class="cursor-pointer font-medium">Lihat aturan</summary>
                <x-aturan :setting="$setting" class="mt-2" />
            </details>
        @endif

        <button class="tombol tombol-utama w-full disabled:cursor-wait disabled:opacity-60">{{ $submission ? 'Kirim perbaikan' : 'Kirim pengajuan' }}</button>
    </section>
</form>
