<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->isSuperAdmin()) {
            return $this->redirectAuthenticatedUser();
        }

        return view('auth.system-login');
    }

    public function login(Request $request): RedirectResponse
    {
        if (Auth::check() && Auth::user()->isSuperAdmin()) {
            return $this->redirectAuthenticatedUser();
        }

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $remember = $request->boolean('remember');

        if (! Auth::attempt([
            'email' => strtolower(trim($credentials['email'])),
            'password' => $credentials['password'],
            'role_id' => Role::idFor(Role::SUPER_ADMIN),
            'is_active' => true,
        ], $remember)) {
            throw ValidationException::withMessages([
                'email' => 'The provided system owner credentials do not match our records.',
            ]);
        }

        $request->session()->regenerate();

        /** @var User $owner */
        $owner = Auth::user();
        app(ActivityLogService::class)->record(
            actor: $owner,
            action: 'system.login',
            description: 'Signed in to System Console',
            method: 'POST',
            path: '/'.ltrim($request->path(), '/'),
            ipAddress: $request->ip(),
        );

        return redirect()->intended(route('system.operators.index'))
            ->with('success', 'Welcome back, '.Auth::user()->name);
    }

    private function redirectAuthenticatedUser(): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->isSuperAdmin()) {
            return redirect()->intended(route('system.operators.index'));
        }

        if ($user->isOperator()) {
            return redirect()->intended(route('operator.dashboard'));
        }

        return redirect()->route('home');
    }
}
