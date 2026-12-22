<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Enums\PaymentMethodOption;
use App\Models\Setting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

/** Formulir pengajuan dan kirim ulang dari halaman kelompok. */
class ClaimRequest extends FormRequest
{
    private const BANK_FIELDS = ['bank', 'no_rekening', 'pemilik_rekening'];

    /**
     * Selalu kembali ke halaman kelompok. Alamat "sebelumnya" di sesi tidak bisa dipakai,
     * karena halaman ini tidak mengirim Referer dan foto yang dimuat ikut tercatat di sana.
     */
    protected function getRedirectUrl(): string
    {
        return route('kelompok.show', $this->route('group')->token);
    }

    protected function prepareForValidation(): void
    {
        $nominal = trim((string) $this->input('nominal_nota'));

        // Hanya titik ribuan yang dibuang. Koma atau desimal dibiarkan supaya ditolak, bukan ditebak.
        if (preg_match('/^(?:rp\.?\s*)?(\d{1,3}(?:\.\d{3})+|\d+)$/i', $nominal, $match)) {
            $nominal = str_replace('.', '', $match[1]);
        }

        $this->merge([
            'nominal_nota' => $nominal,
            'whatsapp' => preg_replace('/[\s.-]/', '', (string) $this->input('whatsapp')),
            'no_rekening' => preg_replace('/[\s.-]/', '', (string) $this->input('no_rekening')) ?: null,
        ]);

        // Rekening diabaikan jika metodenya tidak memakai transfer.
        if (! $this->wantsTransfer()) {
            $this->merge(array_fill_keys(self::BANK_FIELDS, null));
        }
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $photo = [
            // Saat kirim ulang, foto yang tidak diganti boleh dikosongkan.
            $this->isMethod('post') ? 'required' : 'nullable',
            File::types(['jpg', 'jpeg', 'png', 'webp', 'pdf'])->max(10 * 1024),
        ];
        $bank = $this->wantsTransfer() ? 'required' : 'nullable';

        return [
            'judul_poster' => ['required', 'string', 'max:255'],
            'whatsapp' => ['required', 'regex:/^(\+?62|0)8\d{7,12}$/'],
            'tanggal_cetak' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'percetakan' => ['required', 'string', 'max:255'],
            'nomor_nota' => ['nullable', 'string', 'max:100'],
            'nominal_nota' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'metode' => [
                Rule::requiredIf($this->methodOption() === PaymentMethodOption::Keduanya),
                Rule::enum(PaymentMethod::class),
            ],
            'bank' => [$bank, 'string', 'max:100'],
            'no_rekening' => [$bank, 'regex:/^\d{5,30}$/'],
            'pemilik_rekening' => [$bank, 'string', 'max:255'],
            'nota' => $photo,
            'poster' => $photo,
            'setuju_aturan' => ['accepted'],
        ];
    }

    /**
     * Isian untuk kelas aksi. File disimpan terpisah oleh controller.
     *
     * @return array<string, mixed>
     */
    public function claimData(): array
    {
        $data = $this->safe()->except(['nota', 'poster', 'metode', 'setuju_aturan']);

        return [
            ...$data,
            'nominal_nota' => (int) $data['nominal_nota'],
            'nomor_nota' => $data['nomor_nota'] ?? null,
            'setuju_aturan' => $this->boolean('setuju_aturan'),
        ];
    }

    private function wantsTransfer(): bool
    {
        return match ($this->methodOption()) {
            PaymentMethodOption::Transfer => true,
            PaymentMethodOption::Tunai => false,
            PaymentMethodOption::Keduanya => $this->input('metode') === PaymentMethod::Transfer->value,
        };
    }

    private function methodOption(): PaymentMethodOption
    {
        return Setting::current()->metode_bayar;
    }
}
