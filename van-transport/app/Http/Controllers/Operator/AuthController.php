<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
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
        if (Auth::check() && Auth::user()->isOperator()) {
            return $this->redirectAuthenticatedUser();
        }

        return view('auth.operator-login');
    }

    public function login(Request $request): RedirectResponse
    {
        if (Auth::check() && Auth::user()->isOperator()) {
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
            'role' => 'operator',
            'is_active' => true,
        ], $remember)) {
            throw ValidationException::withMessages([
                'email' => 'The provided terminal operator credentials do not match our records.',
            ]);
        }

        $request->session()->regenerate();

        /** @var User $operator */
        $operator = Auth::user();
        $operator->loadMissing('terminal');
        app(ActivityLogService::class)->record(
            actor: $operator,
            action: 'operator.login',
            description: 'Signed in to Operator Panel',
            method: 'POST',
            path: '/'.ltrim($request->path(), '/'),
            terminalId: $operator->terminal_id,
            terminalName: $operator->terminal?->name,
            ipAddress: $request->ip(),
        );

        return redirect()->intended(route('operator.dashboard'))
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
