<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CashClosingRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'kas_dihitung' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'tanda_terima_dihitung' => ['required', 'integer', 'min:0', 'max:100000'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
