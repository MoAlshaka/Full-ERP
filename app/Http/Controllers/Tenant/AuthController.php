<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function __construct(
        protected AuthService $authService
    ) {}

    public function showLoginForm(): View
    {
        return view('tenant.auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->validated();
        $remember = $request->boolean('remember');

        if ($this->authService->login($credentials, $remember, 'web')) {
            // Barrier Check: Ensure they are a Tenant
            if (Auth::guard('web')->user()->tenant_id === null) {
                $this->authService->logout('web');
                return back()->withErrors([
                    'email' => ___('Unauthorized. You must belong to a valid Tenant.'),
                ])->onlyInput('email');
            }

            $request->session()->regenerate();
            return redirect()->intended(route('tenant.dashboard'));
        }

        return back()->withErrors([
            'email' => __('auth.failed'),
        ])->onlyInput('email');
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->authService->logout('web');
        return redirect()->route('tenant.login');
    }
}
