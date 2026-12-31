<?php

namespace App\Http\Requests;

use App\Actions\UpdateSettings;
use App\Enums\PaymentMethodOption;
use App\Models\Setting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SettingRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            // Alasan wajib jika nominal diubah setelah dipakai menyetujui atau membayar.
            'alasan_plafon' => [Rule::requiredIf(fn (): bool => $this->integer('plafon') !== Setting::current()->plafon && UpdateSettings::hasApprovals()), 'nullable', 'string', 'max:500'],
            'alasan_kas_awal' => [Rule::requiredIf(fn (): bool => $this->integer('kas_awal') !== Setting::current()->kas_awal && UpdateSettings::hasCashActivity()), 'nullable', 'string', 'max:500'],
            'plafon' => ['required', 'integer', 'min:0', 'max:1000000000'],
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
