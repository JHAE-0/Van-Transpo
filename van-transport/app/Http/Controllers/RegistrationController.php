<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use App\Services\PhoneVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    private const SESSION_KEY = 'phone_verification';

    public function __construct(private readonly PhoneVerificationService $phoneVerification) {}

    public function showRegister(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectAuthenticatedUser();
        }

        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectAuthenticatedUser();
        }

        $request->merge([
            'phone' => User::normalizePhone((string) $request->input('phone')),
        ]);

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:50'],
            'middle_initial' => ['nullable', 'string', 'max:5', 'regex:/^[A-Za-z]+\.?$/'],
            'last_name' => ['required', 'string', 'max:50'],
            'phone' => [
                'required',
                'string',
                'regex:/^09\d{9}$/',
                Rule::unique('users', 'phone')->where(
                    fn ($query) => $query->where('role_id', Role::idFor(Role::STUDENT))
                ),
            ],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'middle_initial.regex' => 'Middle initial must contain letters only (e.g. R).',
            'phone.regex' => 'Enter a valid Philippine mobile number (e.g. 09123456789).',
            'phone.unique' => 'A student account with this mobile number already exists.',
        ]);

        $middleInitial = filled($validated['middle_initial'] ?? null)
            ? rtrim(strtoupper(trim((string) $validated['middle_initial'])), '.')
            : null;
        $firstName = trim((string) preg_replace('/\s+/', ' ', $validated['first_name']));
        $lastName = trim((string) preg_replace('/\s+/', ' ', $validated['last_name']));
        $fullName = User::formatFullName($firstName, $middleInitial, $lastName);

        $result = $this->phoneVerification->begin(
            request: $request,
            sessionKey: self::SESSION_KEY,
            payload: [
                'first_name' => $firstName,
                'middle_initial' => $middleInitial,
                'last_name' => $lastName,
                'name' => $fullName,
                'password' => Hash::make($validated['password']),
            ],
            phone: $validated['phone'],
            smsContext: 'Phone verification code',
        );

        if (! $result['sent']) {
            return back()
                ->withInput($request->only('first_name', 'middle_initial', 'last_name', 'phone'))
                ->with('error', 'We could not send your verification code. Please try again.');
        }

        return redirect()->route('register.verify')
            ->with('status', $result['usedFallback']
                ? 'TextBee could not send an SMS, so a demo verification code is shown below.'
                : 'We sent a 6-digit verification code to '.$result['maskedPhone'].'.');
    }

    public function showVerification(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectAuthenticatedUser();
        }

        $state = $this->phoneVerification->currentPending($request, self::SESSION_KEY);
        if ($state['pending'] === null) {
            return redirect()->route('register')->with('error', $state['error']);
        }

        $pending = $state['pending'];

        return view('auth.verify-phone', [
            'phone' => $this->phoneVerification->maskPhone((string) $pending['phone']),
            'demoCode' => $this->phoneVerification->shouldShowDemoCode($pending) ? $pending['code'] : null,
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectAuthenticatedUser();
        }

        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.digits' => 'Enter the 6-digit code from your SMS.',
        ]);

        $check = $this->phoneVerification->verifyCode($request, self::SESSION_KEY, (string) $validated['code']);

        if ($check['status'] === 'expired' || $check['status'] === 'too_many_attempts') {
            return redirect()->route('register')->with('error', $check['message']);
        }

        if ($check['status'] === 'invalid') {
            return back()->with('error', $check['message']);
        }

        $pending = $check['pending'];

        if (User::where('phone', $pending['phone'])->where('role_id', Role::idFor(Role::STUDENT))->exists()) {
            $request->session()->forget(self::SESSION_KEY);

            return redirect()->route('register')
                ->with('error', 'A student account with this mobile number already exists.');
        }

        $nameParts = isset($pending['first_name'], $pending['last_name'])
            ? [
                'first_name' => $pending['first_name'],
                'middle_initial' => $pending['middle_initial'] ?? null,
                'last_name' => $pending['last_name'],
            ]
            : User::splitFullName((string) ($pending['name'] ?? ''));

        $user = User::create([
            'role_id' => Role::idFor(Role::STUDENT),
            'first_name' => $nameParts['first_name'],
            'middle_initial' => $nameParts['middle_initial'],
            'last_name' => $nameParts['last_name'],
            'phone' => $pending['phone'],
            'password' => $pending['password'],
        ]);

        $request->session()->forget(self::SESSION_KEY);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('reservations.my'))
            ->with('success', 'Your mobile number is verified and your account has been created. Welcome!');
    }

    public function resend(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectAuthenticatedUser();
        }

        $result = $this->phoneVerification->resend($request, self::SESSION_KEY, 'Phone verification code');

        return match ($result['status']) {
            'expired' => redirect()->route('register')->with('error', $result['message']),
            'cooldown', 'failed' => back()->with('error', $result['message']),
            default => back()->with('status', $result['message']),
        };
    }

    private function redirectAuthenticatedUser(): RedirectResponse
    {
        $user = Auth::user();

        if ($user->isSuperAdmin()) {
            return redirect()->intended(route('system.operators.index'));
        }

        if ($user->isOperator()) {
            return redirect()->intended(route('operator.dashboard'));
        }

        return redirect()->intended(route('reservations.my'));
    }
}
