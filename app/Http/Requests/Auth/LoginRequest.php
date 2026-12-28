<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // `email` is retained for Breeze/API compatibility while the UI
            // may submit the more flexible `login` field.
            'login' => ['nullable', 'string', 'required_without:email'],
            'email' => ['nullable', 'string', 'required_without:login'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        // 1. Ambil input dari user
        $loginInput = $this->input('login', $this->input('email'));

        // 2. Deteksi apakah input berupa format email yang valid?
        // Jika ya, gunakan kolom 'email' di database. Jika tidak, gunakan kolom 'username'.
        $loginType = filter_var($loginInput, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        // 3. Siapkan array credentials untuk dicocokkan ke database
        $credentials = [
            $loginType => $loginInput,
            'password' => $this->input('password'),
        ];

        // 4. Lakukan percobaan login
        if (! Auth::attempt($credentials, $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey(), 900);

            if (RateLimiter::tooManyAttempts($this->throttleKey(), 3)) {
                event(new Lockout($this));

                $seconds = RateLimiter::availableIn($this->throttleKey());

                throw ValidationException::withMessages([
                    'login' => 'Terlalu banyak percobaan login. Silakan coba lagi dalam '.ceil($seconds / 60).' menit.',
                ]);
            }

            throw ValidationException::withMessages([
                'login' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 3)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'login' => 'Terlalu banyak percobaan login. Silakan coba lagi dalam '.ceil($seconds / 60).' menit.',
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->input('login', $this->input('email'))).'|'.$this->ip());
    }
}
