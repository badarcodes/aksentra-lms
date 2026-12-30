<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Validate;
use Livewire\Component;

class LoginForm extends Component
{
    #[Validate('required|string|max:255', as: 'Email atau Username')]
    public string $login = '';

    #[Validate('required|string|min:6', as: 'Kata Sandi')]
    public string $password = '';

    public bool $remember = false;

    public bool $showPassword = false;

    public function fillDemoAccount(string $identifier, string $password = 'password'): void
    {
        if (! app()->isLocal()) {
            return;
        }

        $this->login = $identifier;
        $this->password = $password;
        $this->resetValidation();
    }

    public function authenticate(): void
    {
        $this->validate();

        $throttleKey = Str::transliterate(Str::lower(trim($this->login)).'|'.request()->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'login' => "Terlalu banyak percobaan masuk. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        $identifier = trim($this->login);
        $user = User::query()
            ->where('email', $identifier)
            ->orWhere('username', $identifier)
            ->orWhere('identity_number', $identifier)
            ->first();

        if ($user && ! $user->is_active) {
            throw ValidationException::withMessages([
                'login' => 'Akun Anda saat ini nonaktif. Silakan hubungi administrator AKSENTRA.',
            ]);
        }

        $authenticated = $user && Auth::attempt(['email' => $user->email, 'password' => $this->password], $this->remember);

        if (! $authenticated) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'login' => 'Kredensial tidak cocok dengan data yang terdaftar.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        Session::regenerate();

        $authenticatedUser = Auth::user();
        if ($authenticatedUser instanceof User) {
            $authenticatedUser->forceFill(['last_login_at' => now()])->save();
        }

        $this->redirectIntended(route('dashboard'));
    }

    public function render(): View
    {
        return view('livewire.auth.login-form');
    }
}
