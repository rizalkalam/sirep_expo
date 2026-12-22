<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $account = $this->route('user');

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($account)],
            'password' => [$account ? 'nullable' : 'required', 'string', 'min:8', 'max:72'],
        ];

        // Admin tidak bisa menurunkan peran atau menonaktifkan akunnya sendiri.
        if (! $account?->is($this->user())) {
            $rules['role'] = ['required', Rule::enum(UserRole::class)];
            $rules['is_active'] = ['required', 'boolean'];
        }

        return $rules;
    }

    /** @return array<string, mixed> kata sandi kosong berarti tidak diganti */
    public function attributesToSave(): array
    {
        $data = $this->validated();

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        return $data;
    }
}
