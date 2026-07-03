<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'L\'adresse email est obligatoire.',
            'email.email' => 'L\'adresse email n\'est pas valide.',
            'password.required' => 'Le mot de passe est obligatoire.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => Str::lower(trim((string) $this->input('email'))),
        ]);
    }

    /**
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $email = $this->input('email');
        $password = $this->input('password');

        Log::debug('Login attempt', [
            'email' => $email,
            'ip' => $this->ip(),
            'db' => config('database.connections.'.config('database.default').'.database'),
        ]);

        $user = User::where('email', $email)->first();

        if (! $user) {
            Log::warning('Login failed: user not found', [
                'email' => $email,
                'db' => config('database.connections.'.config('database.default').'.database'),
                'users_count' => User::count(),
            ]);
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        $hashValid = Hash::check($password, $user->getAuthPassword());

        Log::debug('Login user lookup', [
            'email' => $email,
            'user_id' => $user->id,
            'role' => $user->role->value,
            'is_active' => $user->is_active,
            'email_verified' => $user->hasVerifiedEmail(),
            'two_factor_enabled' => $user->two_factor_enabled,
            'hash_check' => $hashValid,
        ]);

        if (! $hashValid) {
            Log::warning('Login failed: invalid password', [
                'email' => $email,
                'user_id' => $user->id,
            ]);
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        if (! $user->is_active) {
            Log::warning('Login failed: inactive account', ['email' => $email, 'user_id' => $user->id]);
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => 'Votre compte est désactivé. Contactez l\'administrateur.',
            ]);
        }

        Auth::login($user, $this->boolean('remember'));

        Log::debug('Login Auth::login succeeded', [
            'email' => $email,
            'user_id' => $user->id,
            'auth_check' => Auth::check(),
            'auth_id' => Auth::id(),
            'session_id' => $this->session()->getId(),
        ]);

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
