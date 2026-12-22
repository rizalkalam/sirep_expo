<?php

namespace App\Http\Requests;

use App\Actions\UpdateSettings;
use App\Enums\PaymentMethodOption;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SettingRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            // Kolom plafon dinonaktifkan di formulir saat terkunci, sehingga tidak ikut terkirim.
            'plafon' => [Rule::requiredIf(fn (): bool => ! UpdateSettings::isPlafonLocked()), 'integer', 'min:0', 'max:1000000000'],
            'kas_awal' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'metode_bayar' => ['required', Rule::enum(PaymentMethodOption::class)],
            'batas_pengajuan' => ['nullable', 'date_format:Y-m-d'],
            'batas_pengambilan' => ['nullable', 'date_format:Y-m-d'],
            'batas_sanggahan' => ['nullable', 'date_format:Y-m-d'],
            'jadwal_pengambilan' => ['nullable', 'string', 'max:1000'],
            'tempat_pengambilan' => ['nullable', 'string', 'max:255'],
            'kontak' => ['nullable', 'string', 'max:255'],
        ];
    }
}
