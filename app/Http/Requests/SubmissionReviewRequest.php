<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubmissionReviewRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('alasan')) {
            $this->merge(['alasan' => trim((string) $this->input('alasan'))]);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        if ($this->routeIs('panitia.pengajuan.setujui')) {
            return [
                'biaya_tidak_diganti' => ['required', 'integer', 'min:0', 'max:1000000000'],
                'maksimal_diganti' => ['nullable', 'integer'],
            ];
        }

        return [
            'alasan' => ['required', 'string', 'max:2000'],
        ];
    }

    public function reason(): string
    {
        return (string) $this->input('alasan');
    }

    public function nonClaimCost(): int
    {
        return (int) $this->input('biaya_tidak_diganti');
    }

    /** Hanya dibandingkan dengan Pengaturan, tidak pernah dipakai menghitung. */
    public function seenLimit(): ?int
    {
        return $this->filled('maksimal_diganti') ? $this->integer('maksimal_diganti') : null;
    }
}
