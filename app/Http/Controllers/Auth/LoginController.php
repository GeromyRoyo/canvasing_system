<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\Procurement\AuditService;
use App\Support\Roles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function show(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route($this->landingRoute());
        }

        return view('auth.login');
    }

    private function landingRoute(): string
    {
        return Auth::user()?->hasRole(Roles::VENDOR)
            ? 'vendor.dashboard'
            : 'dashboard';
    }

    /**
     * Authenticate an existing, active account. Registration is intentionally
     * unavailable — only a head can create accounts.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->validated();

        $authenticated = Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
            'is_active' => true,
        ], $request->boolean('remember'));

        if (! $authenticated) {
            throw ValidationException::withMessages([
                'email' => 'These credentials do not match an active account.',
            ]);
        }

        $request->session()->regenerate();

        $this->audit->record('auth.login', Auth::user());

        return redirect()->intended(route($this->landingRoute()));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->audit->record('auth.logout', Auth::user());

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'You have been signed out.');
    }
}
