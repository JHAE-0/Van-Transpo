<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\OperatorRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\PhoneVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    private const SESSION_KEY = 'operator_phone_verification';

    public function __construct(private readonly PhoneVerificationService $phoneVerification) {}

    public function showRegister(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->isOperator()) {
            return redirect()->route('operator.dashboard');
        }

        return view('auth.operator-register');
    }

    public function register(Request $request): RedirectResponse
    {
        if (Auth::check() && Auth::user()->isOperator()) {
            return redirect()->route('operator.dashboard');
        }

        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
            'phone' => User::normalizePhone((string) $request->input('phone')),
        ]);

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'middle_initial' => ['nullable', 'string', 'max:5', 'regex:/^[A-Za-z]+\.?$/'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => [
                'required',
                'string',
                'regex:/^09\d{9}$/',
                Rule::unique('users', 'phone')->where(
                    fn ($query) => $query->where('role_id', Role::idFor(Role::OPERATOR))
                ),
            ],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'middle_initial.regex' => 'Middle initial must contain letters only (e.g. R).',
            'phone.regex' => 'Enter a valid Philippine mobile number (e.g. 09123456789).',
            'phone.unique' => 'An operator account with this mobile number already exists.',
        ]);

        $middleInitial = filled($validated['middle_initial'] ?? null)
            ? rtrim(strtoupper(trim((string) $validated['middle_initial'])), '.')
            : null;
        $firstName = trim((string) preg_replace('/\s+/', ' ', $validated['first_name']));
        $lastName = trim((string) preg_replace('/\s+/', ' ', $validated['last_name']));

        $result = $this->phoneVerification->begin(
            request: $request,
            sessionKey: self::SESSION_KEY,
            payload: [
                'first_name' => $firstName,
                'middle_initial' => $middleInitial,
                'last_name' => $lastName,
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ],
            phone: $validated['phone'],
            smsContext: 'Operator registration verification code',
        );

        if (! $result['sent']) {
            return back()
                ->withInput($request->only('first_name', 'middle_initial', 'last_name', 'email', 'phone'))
                ->with('error', 'We could not send your verification code. Please try again.');
        }

        return redirect()->route('operator.register.verify')
            ->with('status', $result['usedFallback']
                ? 'TextBee could not send an SMS, so a demo verification code is shown below.'
                : 'We sent a 6-digit verification code to '.$result['maskedPhone'].'.');
    }

    public function showVerification(Request $request): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->isOperator()) {
            return redirect()->route('operator.dashboard');
        }

        $state = $this->phoneVerification->currentPending($request, self::SESSION_KEY);
        if ($state['pending'] === null) {
            return redirect()->route('operator.register')->with('error', $state['error']);
        }

        $pending = $state['pending'];

        return view('auth.operator-verify-phone', [
            'phone' => $this->phoneVerification->maskPhone((string) $pending['phone']),
            'demoCode' => $this->phoneVerification->shouldShowDemoCode($pending) ? $pending['code'] : null,
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        if (Auth::check() && Auth::user()->isOperator()) {
            return redirect()->route('operator.dashboard');
        }

        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.digits' => 'Enter the 6-digit code from your SMS.',
        ]);

        $check = $this->phoneVerification->verifyCode($request, self::SESSION_KEY, (string) $validated['code']);

        if ($check['status'] === 'expired' || $check['status'] === 'too_many_attempts') {
            return redirect()->route('operator.register')->with('error', $check['message']);
        }

        if ($check['status'] === 'invalid') {
            return back()->with('error', $check['message']);
        }

        $pending = $check['pending'];

        if (User::where('email', $pending['email'])->exists() || User::where('phone', $pending['phone'])->where('role_id', Role::idFor(Role::OPERATOR))->exists()) {
            $request->session()->forget(self::SESSION_KEY);

            return redirect()->route('operator.register')
                ->with('error', 'An account with this email exists, or an operator account with this mobile number already exists.');
        }

        DB::transaction(function () use ($pending) {
            $operator = User::create([
                'role_id' => Role::idFor(Role::OPERATOR),
                'first_name' => $pending['first_name'],
                'middle_initial' => $pending['middle_initial'] ?? null,
                'last_name' => $pending['last_name'],
                'email' => $pending['email'],
                'phone' => $pending['phone'],
                'password' => $pending['password'],
                'is_active' => false,
            ]);

            OperatorRequest::create([
                'user_id' => $operator->id,
                'status' => OperatorRequest::STATUS_PENDING,
            ]);
        });

        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('operator.login')
            ->with('success', 'Your mobile number is verified! Your operator account request has been sent to the System Owner for approval.');
    }

    public function resend(Request $request): RedirectResponse
    {
        if (Auth::check() && Auth::user()->isOperator()) {
            return redirect()->route('operator.dashboard');
        }

        $result = $this->phoneVerification->resend($request, self::SESSION_KEY, 'Operator registration verification code');

        return match ($result['status']) {
            'expired' => redirect()->route('operator.register')->with('error', $result['message']),
            'cooldown', 'failed' => back()->with('error', $result['message']),
            default => back()->with('status', $result['message']),
        };
    }
}
