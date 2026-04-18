<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;

class AuthService
{
    /**
     * Attempt to authenticate the user using the given credentials.
     *
     * @param array $credentials
     * @param bool $remember
     * @param string $guard
     * @return bool
     */
    public function login(array $credentials, bool $remember = false, string $guard = 'web'): bool
    {
        return Auth::guard($guard)->attempt($credentials, $remember);
    }

    /**
     * Log the user out of the application.
     *
     * @param string $guard
     * @return void
     */
    public function logout(string $guard = 'web'): void
    {
        Auth::guard($guard)->logout();
        session()->invalidate();
        session()->regenerateToken();
    }
}
