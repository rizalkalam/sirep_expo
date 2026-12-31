<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    private const MAX_ATTEMPTS = 5;

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            // Panjangnya diperiksa dulu: memeriksa format teks yang sangat panjang membebani server.
            'email' => ['bail', 'required', 'string', 'max:255', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    public function authenticate(): void
    {
        // Memakai email dan IP, supaya satu Wi-Fi kampus tidak ikut terblokir.
        $key = 'login|'.Str::lower($this->string('email')->value()).'|'.$this->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'email' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($key).' detik.',
            ]);
        }

        if (! Auth::attempt([...$this->only('email', 'password'), 'is_active' => true], $this->boolean('ingat'))) {
            RateLimiter::hit($key);

            throw ValidationException::withMessages(['email' => 'Email atau kata sandi salah, atau akun tidak aktif.']);
        }

        RateLimiter::clear($key);
    }
}
