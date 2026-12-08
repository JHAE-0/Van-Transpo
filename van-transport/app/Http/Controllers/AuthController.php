<?php

namespace App\Http\Controllers;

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
        if (Auth::check()) {
            return $this->redirectForUser(Auth::user());
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectForUser(Auth::user());
        }

        $credentials = $request->validate([
            'identifier' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $value = User::normalizePhone($credentials['identifier']);

        if (! preg_match('/^09\d{9}$/', $value)) {
            throw ValidationException::withMessages([
                'identifier' => 'Enter a valid Philippine mobile number (e.g. 09123456789).',
            ]);
        }

        $remember = $request->boolean('remember');

        if (! Auth::attempt([
            'phone' => $value,
            'password' => $credentials['password'],
            'role_id' => Role::idFor(Role::STUDENT),
            'is_active' => true,
        ], $remember)) {
            throw ValidationException::withMessages([
                'identifier' => 'The provided credentials do not match our records.',
            ]);
        }

        $request->session()->regenerate();

        return $this->redirectForUser(Auth::user())
            ->with('success', 'Welcome back, '.Auth::user()->name);
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user && ($user->isSuperAdmin() || $user->isOperator())) {
            $user->loadMissing('terminal');
            app(ActivityLogService::class)->record(
                actor: $user,
                action: $user->isSuperAdmin() ? 'system.logout' : 'operator.logout',
                description: $user->isSuperAdmin() ? 'Signed out of System Console' : 'Signed out of Operator Panel',
                method: 'POST',
                path: '/'.ltrim($request->path(), '/'),
                terminalId: $user->terminal_id,
                terminalName: $user->terminal?->name,
                ipAddress: $request->ip(),
            );
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('success', 'You have been logged out successfully.');
    }

    private function redirectForUser(User $user): RedirectResponse
    {
        if ($user->isSuperAdmin()) {
            return redirect()->intended(route('system.operators.index'));
        }

        if ($user->isOperator()) {
            return redirect()->intended(route('operator.dashboard'));
        }

        return redirect()->intended(route('home'));
    }
}
