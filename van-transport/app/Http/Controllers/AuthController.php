<?php

namespace App\Http\Controllers;

use App\Models\User;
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

        if (! Auth::attempt(['phone' => $value, 'password' => $credentials['password']], $remember)) {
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
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('success', 'You have been logged out successfully.');
    }

    private function redirectForUser(User $user): RedirectResponse
    {
        return redirect()->intended(
            $user->isAdmin() ? route('admin.dashboard') : route('reservations.my')
        );
    }
}
