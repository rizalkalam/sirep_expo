<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Support\PaymentDetails;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

/** Konfirmasi pembayaran. Nominal tidak pernah diterima dari formulir ini. */
class PaymentRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $file = File::types(['jpg', 'jpeg', 'png', 'webp', 'pdf'])->max(10 * 1024);
        $rules = [
            'metode' => ['required', Rule::enum(PaymentMethod::class)],
            'nota_asli' => ['accepted'],
            'bukti' => ['required', $file],
            'alasan_telat' => ['nullable', 'string', 'max:2000'],
        ];

        if ($this->input('metode') !== PaymentMethod::Tunai->value) {
            return $rules;
        }

        return [
            ...$rules,
            'ktm' => ['accepted'],
            'hitung' => ['accepted'],
            'tanda_tangan' => ['accepted'],
            'pengambil_nama' => ['required', 'string', 'max:255'],
            'pengambil_nim' => ['required', 'string', 'max:30'],
            'is_pengganti' => ['boolean'],
            'izin' => [Rule::requiredIf($this->boolean('is_pengganti')), $file],
        ];
    }

    public function details(string $buktiPath, ?string $izinPath): PaymentDetails
    {
        return new PaymentDetails(
            metode: PaymentMethod::from($this->validated('metode')),
            buktiPath: $buktiPath,
            notaAsliDiterima: $this->boolean('nota_asli'),
            pengambilNama: $this->validated('pengambil_nama'),
            pengambilNim: $this->validated('pengambil_nim'),
            isPengganti: $this->boolean('is_pengganti'),
            izinPath: $izinPath,
            alasanTelat: $this->validated('alasan_telat'),
        );
    }
}
