<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DisputeRequest extends FormRequest
{
    /** Selalu kembali ke halaman kelompok, dengan alasan yang sama seperti ClaimRequest. */
    protected function getRedirectUrl(): string
    {
        return route('kelompok.show', $this->route('group')->token);
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['sanggahan' => ['required', 'string', 'max:2000']];
    }
}
