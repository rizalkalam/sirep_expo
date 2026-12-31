@php
    use App\Enums\PaymentMethodOption;

    $metodeBayar = $semester->metode_bayar;
    $metode = old('metode', filled($submission?->no_rekening) ? 'transfer' : ($submission ? 'tunai' : null));
    $accept = 'image/jpeg,image/png,image/webp,application/pdf';
    $gantiFoto = $submission ? ' Kosongkan jika tidak diganti.' : '';
    $kartu = 'kartu space-y-6 p-4 lg:p-6';
@endphp

<form id="formulir" method="post" action="{{ route($submission ? 'kelompok.update' : 'kelompok.store', $group->token) }}" enctype="multipart/form-data" class="space-y-6 lg:space-y-8">
    @csrf
    @if ($submission)
        @method('put')
    @endif

    <section class="{{ $kartu }}">
        <h2 class="judul-kartu">Nota</h2>
        <x-unggah name="nota" label="Foto nota" cta="Ambil atau pilih foto nota" :accept="$accept" :required="! $submission" :hint="'Pastikan total dan nama percetakan terbaca.'.$gantiFoto" />
        <x-isian name="nominal_nota" label="Nominal pada nota (rupiah)" inputmode="numeric" placeholder="Contoh: 85000" required :value="$submission?->nominal_nota" hint="Isi sesuai total yang tertulis di nota." />
        <x-isian name="tanggal_cetak" label="Tanggal cetak" type="date" :max="today()->format('Y-m-d')" required :value="$submission?->tanggal_cetak->format('Y-m-d')" />
        <x-isian name="percetakan" label="Nama percetakan" maxlength="255" required :value="$submission?->percetakan" />
        <x-isian name="nomor_nota" label="Nomor nota" maxlength="100" :value="$submission?->nomor_nota" hint="Kosongkan jika nota tidak bernomor." />
    </section>

    <section class="{{ $kartu }}">
        <h2 class="judul-kartu">Poster</h2>
        <x-isian name="judul_poster" label="Judul poster" maxlength="255" placeholder="Tulis judul sesuai poster" required :value="$submission?->judul_poster" />
        <x-unggah name="poster" label="Foto poster yang sudah dicetak" cta="Ambil atau pilih foto poster" :accept="$accept" :required="! $submission" :hint="'Seluruh poster harus terlihat.'.$gantiFoto" />
    </section>

    <section class="{{ $kartu }}">
        <h2 class="judul-kartu">Perwakilan pengambil uang</h2>
        {{-- Didaftarkan panitia, jadi hanya ditampilkan. --}}
        <div>
            <p class="mb-2 text-sm font-semibold">Nama lengkap</p>
            <p class="isian border-garis-halus bg-latar">{{ $group->perwakilan_nama }}</p>
        </div>
        <div>
            <p class="mb-2 text-sm font-semibold">NIM</p>
            <p class="isian border-garis-halus bg-latar">{{ $group->perwakilan_nim }}</p>
            <p class="mt-2 text-[13px] leading-5 text-teks-redup">Didaftarkan panitia. Jika salah, hubungi panitia sebelum mengirim.</p>
        </div>
        <x-isian name="whatsapp" label="Nomor WhatsApp" type="tel" autocomplete="tel" maxlength="20" placeholder="Contoh: 081234567890" required :value="$submission?->whatsapp" hint="Panitia menghubungi nomor ini jika nota perlu diperbaiki." />
    </section>

    @if ($metodeBayar !== PaymentMethodOption::Tunai)
        <section class="{{ $kartu }}">
            <h2 class="judul-kartu">Penerimaan uang</h2>

            @if ($metodeBayar === PaymentMethodOption::Keduanya)
                <fieldset>
                    <legend class="mb-2 text-sm font-semibold">Metode penerimaan</legend>
                    @foreach (['tunai' => 'Ambil tunai', 'transfer' => 'Transfer'] as $value => $label)
                        <label class="flex min-h-11 items-center gap-3">
                            <input type="radio" name="metode" value="{{ $value }}" class="size-6 accent-utama" required @checked($metode === $value)>
                            {{ $label }}
                        </label>
                    @endforeach
                    @error('metode')
                        <p class="text-[13px] text-bahaya">{{ $message }}</p>
                    @enderror
                </fieldset>
            @endif

            <div data-rekening class="space-y-6">
                <x-isian name="bank" label="Nama bank atau e-wallet" maxlength="100" :required="$metodeBayar === PaymentMethodOption::Transfer" :value="$submission?->bank" />
                <x-isian name="no_rekening" label="Nomor rekening" inputmode="numeric" maxlength="40" :required="$metodeBayar === PaymentMethodOption::Transfer" :value="$submission?->no_rekening" />
                <x-isian name="pemilik_rekening" label="Nama pemilik rekening" maxlength="255" :required="$metodeBayar === PaymentMethodOption::Transfer" :value="$submission?->pemilik_rekening" />
            </div>
        </section>
    @endif

    <div class="space-y-4">
        <div>
            <label class="flex min-h-11 items-start gap-3 py-3">
                <input type="checkbox" name="setuju_aturan" value="1" class="size-6 shrink-0 accent-utama" required @checked(old('setuju_aturan'))>
                <span>Data ini benar, dan kelompok kami menyetujui aturan reimburse, termasuk tidak mengajukan klaim lagi untuk poster yang sama.</span>
            </label>
            @error('setuju_aturan')
                <p class="text-[13px] text-bahaya">{{ $message }}</p>
            @enderror
        </div>

        <button class="tombol tombol-utama w-full disabled:cursor-wait disabled:opacity-60 lg:w-auto">{{ $submission ? 'Kirim perbaikan' : 'Kirim nota' }}</button>
    </div>
</form>
