<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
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

        $email = strtolower(trim($credentials['email']));
        $remember = $request->boolean('remember');

        $candidate = User::with('operatorRequest')
            ->forRole(Role::OPERATOR)
            ->where('email', $email)
            ->first();

        if ($candidate && Hash::check($credentials['password'], $candidate->password)) {
            if ($candidate->operatorRequest?->isPending()) {
                throw ValidationException::withMessages([
                    'email' => 'Your operator account request is still pending approval by the System Owner.',
                ]);
            }

            if ($candidate->operatorRequest?->isRejected()) {
                throw ValidationException::withMessages([
                    'email' => 'Your operator account request was declined by the System Owner.',
                ]);
            }
        }

        if (! Auth::attempt([
            'email' => $email,
            'password' => $credentials['password'],
            'role_id' => Role::idFor(Role::OPERATOR),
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

        if (! $operator->terminal_id) {
            return redirect()->route('operator.terminal.setup')
                ->with('success', 'Welcome, '.Auth::user()->name.'! Please choose an existing terminal or create a new one.');
        }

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
            if (! $user->terminal_id) {
                return redirect()->route('operator.terminal.setup');
            }

            return redirect()->intended(route('operator.dashboard'));
        }

        return redirect()->route('home');
    }
}
