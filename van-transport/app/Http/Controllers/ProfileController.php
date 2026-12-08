<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use App\Services\TextBeeSmsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    private const SESSION_KEY = 'profile_update_verification';

    private const CODE_LIFETIME_MINUTES = 10;

    private const MAX_ATTEMPTS = 5;

    private const RESEND_COOLDOWN_SECONDS = 60;

    public function __construct(private readonly TextBeeSmsService $smsService) {}

    public function edit(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->isStudent(), 403);

        $pending = $request->session()->get(self::SESSION_KEY);
        $hasPending = is_array($pending)
            && (int) ($pending['user_id'] ?? 0) === $user->id
            && ! $this->isExpired($pending);

        return view('profile.edit', [
            'user' => $user,
            'hasPendingVerification' => $hasPending,
        ]);
    }

    public function requestUpdate(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->isStudent(), 403);

        $request->merge([
            'phone' => User::normalizePhone((string) $request->input('phone')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => [
                'required',
                'string',
                'regex:/^09\d{9}$/',
                Rule::unique('users', 'phone')->ignore($user->id)->where(
                    fn ($query) => $query->where('role_id', Role::idFor(Role::STUDENT))
                ),
            ],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ], [
            'phone.regex' => 'Enter a valid Philippine mobile number (e.g. 09123456789).',
            'phone.unique' => 'A student account with this mobile number already exists.',
        ]);

        $newName = trim($validated['name']);
        $newPhone = $validated['phone'];
        $hasNewPassword = filled($validated['password'] ?? null);

        if ($newName === $user->name && $newPhone === $user->phone && ! $hasNewPassword) {
            return back()->with('error', 'No changes were detected on your profile.');
        }

        $code = $this->smsService->generateCode();
        $smsSent = $this->sendProfileCode($newPhone, $code);
        $isLocal = $this->smsService->allowsLocalSmsFallback();
        $smsConfigured = filled(config('services.textbee.key'));

        if ((! $smsSent || ! $smsConfigured) && ! $isLocal) {
            return back()
                ->withInput($request->only('name', 'phone'))
                ->with('error', 'We could not send your verification code. Please try again.');
        }

        $usedFallback = $isLocal && (! $smsSent || ! $smsConfigured);

        if ($usedFallback && ! $smsSent) {
            Log::warning('TextBee SMS failed; using local profile verification fallback.', [
                'user_id' => $user->id,
                'phone' => $newPhone,
                'code' => $code,
            ]);
        }

        $request->session()->put(self::SESSION_KEY, [
            'user_id' => $user->id,
            'name' => $newName,
            'phone' => $newPhone,
            'password' => $hasNewPassword ? Hash::make($validated['password']) : null,
            'code' => $code,
            'expires_at' => now()->addMinutes(self::CODE_LIFETIME_MINUTES)->timestamp,
            'attempts' => 0,
            'last_sent_at' => now()->timestamp,
            'fallback' => $usedFallback,
        ]);

        return redirect()->route('profile.verify')
            ->with('status', $usedFallback
                ? 'TextBee could not send an SMS, so a demo verification code is shown below.'
                : 'We sent a 6-digit verification code to '.$this->smsService->maskPhone($newPhone).'.');
    }

    public function showVerification(Request $request): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->isStudent(), 403);

        $pending = $request->session()->get(self::SESSION_KEY);

        if (! is_array($pending) || (int) ($pending['user_id'] ?? 0) !== $user->id) {
            return redirect()->route('profile.edit')
                ->with('error', 'Please save your profile changes first to receive a verification code.');
        }

        if ($this->isExpired($pending)) {
            $request->session()->forget(self::SESSION_KEY);

            return redirect()->route('profile.edit')
                ->with('error', 'Your verification code expired. Please submit your profile changes again.');
        }

        $showDemoCode = $this->smsService->allowsLocalSmsFallback()
            && ((bool) ($pending['fallback'] ?? false) || $this->smsService->shouldExposeDemoCode());

        return view('profile.verify', [
            'phone' => $this->smsService->maskPhone((string) $pending['phone']),
            'demoCode' => $showDemoCode ? $pending['code'] : null,
            'pendingName' => $pending['name'],
            'pendingPhone' => $pending['phone'],
            'hasPasswordChange' => filled($pending['password'] ?? null),
        ]);
    }

    public function verifyUpdate(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->isStudent(), 403);

        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.digits' => 'Enter the 6-digit code from your SMS.',
        ]);

        $pending = $request->session()->get(self::SESSION_KEY);

        if (! is_array($pending) || (int) ($pending['user_id'] ?? 0) !== $user->id) {
            return redirect()->route('profile.edit')
                ->with('error', 'Please save your profile changes first to receive a verification code.');
        }

        if ($this->isExpired($pending)) {
            $request->session()->forget(self::SESSION_KEY);

            return redirect()->route('profile.edit')
                ->with('error', 'Your verification code expired. Please submit your profile changes again.');
        }

        if ((int) $pending['attempts'] >= self::MAX_ATTEMPTS) {
            $request->session()->forget(self::SESSION_KEY);

            return redirect()->route('profile.edit')
                ->with('error', 'Too many incorrect attempts. Please submit your profile changes again.');
        }

        if (! hash_equals((string) $pending['code'], (string) $validated['code'])) {
            $pending['attempts'] = (int) $pending['attempts'] + 1;
            $request->session()->put(self::SESSION_KEY, $pending);

            return back()->with('error', 'The verification code is incorrect. Please try again.');
        }

        if (User::where('phone', $pending['phone'])
            ->where('role_id', Role::idFor(Role::STUDENT))
            ->where('id', '!=', $user->id)
            ->exists()) {
            $request->session()->forget(self::SESSION_KEY);

            return redirect()->route('profile.edit')
                ->with('error', 'A student account with this mobile number already exists.');
        }

        DB::transaction(function () use ($user, $pending) {
            $user->name = $pending['name'];
            $user->phone = $pending['phone'];

            if (filled($pending['password'] ?? null)) {
                $user->password = $pending['password'];
            }

            $user->save();
        });

        Auth::setUser($user->fresh());
        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('profile.edit')
            ->with('success', 'Your profile information has been updated successfully.');
    }

    public function resend(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->isStudent(), 403);

        $pending = $request->session()->get(self::SESSION_KEY);

        if (! is_array($pending) || (int) ($pending['user_id'] ?? 0) !== $user->id) {
            return redirect()->route('profile.edit')
                ->with('error', 'Please save your profile changes first to receive a verification code.');
        }

        if ($this->isExpired($pending)) {
            $request->session()->forget(self::SESSION_KEY);

            return redirect()->route('profile.edit')
                ->with('error', 'Your verification code expired. Please submit your profile changes again.');
        }

        if (now()->timestamp - (int) $pending['last_sent_at'] < self::RESEND_COOLDOWN_SECONDS) {
            return back()->with('error', 'Please wait a minute before requesting another code.');
        }

        $code = $this->smsService->generateCode();
        $smsSent = $this->sendProfileCode((string) $pending['phone'], $code);
        $isLocal = $this->smsService->allowsLocalSmsFallback();
        $smsConfigured = filled(config('services.textbee.key'));

        if ((! $smsSent || ! $smsConfigured) && ! $isLocal) {
            return back()->with('error', 'We could not send a new verification code. Please try again.');
        }

        $usedFallback = $isLocal && (! $smsSent || ! $smsConfigured);

        if ($usedFallback && ! $smsSent) {
            Log::warning('TextBee SMS failed; using local profile verification fallback.', [
                'user_id' => $user->id,
                'phone' => $pending['phone'],
                'code' => $code,
            ]);
        }

        $pending['code'] = $code;
        $pending['expires_at'] = now()->addMinutes(self::CODE_LIFETIME_MINUTES)->timestamp;
        $pending['attempts'] = 0;
        $pending['last_sent_at'] = now()->timestamp;
        $pending['fallback'] = $usedFallback;
        $request->session()->put(self::SESSION_KEY, $pending);

        return back()->with('status', $usedFallback
            ? 'TextBee could not send an SMS, so a demo verification code is shown below.'
            : 'A new verification code was sent to '.$this->smsService->maskPhone((string) $pending['phone']).'.');
    }

    private function sendProfileCode(string $phone, string $code): bool
    {
        $message = 'Your PUP Lopez Van Transport profile update verification code is '.$code.'. It expires in '.self::CODE_LIFETIME_MINUTES.' minutes.';

        return $this->smsService->send($phone, $message, 'Profile update verification code');
    }

    /**
     * @param  array<string, mixed>  $pending
     */
    private function isExpired(array $pending): bool
    {
        return now()->timestamp > (int) ($pending['expires_at'] ?? 0);
    }
}
