<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class RegistrationController extends Controller
{
    private const SESSION_KEY = 'phone_verification';

    private const CODE_LIFETIME_MINUTES = 10;

    private const MAX_ATTEMPTS = 5;

    private const RESEND_COOLDOWN_SECONDS = 60;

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
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^09\d{9}$/', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'phone.regex' => 'Enter a valid Philippine mobile number (e.g. 09123456789).',
            'phone.unique' => 'An account with this mobile number already exists.',
        ]);

        $code = $this->generateCode();
        $smsSent = $this->sendVerificationCode($validated['phone'], $code);
        $usedFallback = ! $smsSent || blank(config('services.textbee.key'));

        if (! $smsSent && ! $this->allowsLocalSmsFallback()) {
            return back()
                ->withInput($request->only('name', 'phone'))
                ->with('error', 'We could not send your verification code. Please try again.');
        }

        if ($usedFallback && ! $smsSent) {
            Log::warning('TextBee SMS failed; using local verification code fallback.', [
                'phone' => $validated['phone'],
                'code' => $code,
            ]);
        }

        $request->session()->put(self::SESSION_KEY, [
            'name' => trim($validated['name']),
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
            'code' => $code,
            'expires_at' => now()->addMinutes(self::CODE_LIFETIME_MINUTES)->timestamp,
            'attempts' => 0,
            'last_sent_at' => now()->timestamp,
            'fallback' => $usedFallback,
        ]);

        return redirect()->route('register.verify')
            ->with('status', $usedFallback
                ? 'TextBee could not send an SMS, so a demo verification code is shown below.'
                : 'We sent a 6-digit verification code to '.$this->maskPhone($validated['phone']).'.');
    }

    public function showVerification(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectAuthenticatedUser();
        }

        $pending = $request->session()->get(self::SESSION_KEY);

        if (! is_array($pending)) {
            return redirect()->route('register')
                ->with('error', 'Please register first to receive a verification code.');
        }

        if ($this->isExpired($pending)) {
            $request->session()->forget(self::SESSION_KEY);

            return redirect()->route('register')
                ->with('error', 'Your verification code expired. Please register again.');
        }

        $showDemoCode = (bool) ($pending['fallback'] ?? false) || $this->shouldExposeDemoCode();

        return view('auth.verify-phone', [
            'phone' => $this->maskPhone($pending['phone']),
            'demoCode' => $showDemoCode ? $pending['code'] : null,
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

        $pending = $request->session()->get(self::SESSION_KEY);

        if (! is_array($pending)) {
            return redirect()->route('register')
                ->with('error', 'Please register first to receive a verification code.');
        }

        if ($this->isExpired($pending)) {
            $request->session()->forget(self::SESSION_KEY);

            return redirect()->route('register')
                ->with('error', 'Your verification code expired. Please register again.');
        }

        if ((int) $pending['attempts'] >= self::MAX_ATTEMPTS) {
            $request->session()->forget(self::SESSION_KEY);

            return redirect()->route('register')
                ->with('error', 'Too many incorrect attempts. Please register again.');
        }

        if (! hash_equals((string) $pending['code'], (string) $validated['code'])) {
            $pending['attempts'] = (int) $pending['attempts'] + 1;
            $request->session()->put(self::SESSION_KEY, $pending);

            return back()->with('error', 'The verification code is incorrect. Please try again.');
        }

        if (User::where('phone', $pending['phone'])->exists()) {
            $request->session()->forget(self::SESSION_KEY);

            return redirect()->route('register')
                ->with('error', 'An account with this mobile number already exists.');
        }

        $user = User::create([
            'name' => $pending['name'],
            'phone' => $pending['phone'],
            'password' => $pending['password'],
            'role' => 'student',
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

        $pending = $request->session()->get(self::SESSION_KEY);

        if (! is_array($pending)) {
            return redirect()->route('register')
                ->with('error', 'Please register first to receive a verification code.');
        }

        if ($this->isExpired($pending)) {
            $request->session()->forget(self::SESSION_KEY);

            return redirect()->route('register')
                ->with('error', 'Your verification code expired. Please register again.');
        }

        if (now()->timestamp - (int) $pending['last_sent_at'] < self::RESEND_COOLDOWN_SECONDS) {
            return back()->with('error', 'Please wait a minute before requesting another code.');
        }

        $code = $this->generateCode();
        $smsSent = $this->sendVerificationCode($pending['phone'], $code);
        $usedFallback = ! $smsSent || blank(config('services.textbee.key'));

        if (! $smsSent && ! $this->allowsLocalSmsFallback()) {
            return back()->with('error', 'We could not send a new verification code. Please try again.');
        }

        if ($usedFallback && ! $smsSent) {
            Log::warning('TextBee SMS failed; using local verification code fallback.', [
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
            : 'A new verification code was sent to '.$this->maskPhone($pending['phone']).'.');
    }

    private function sendVerificationCode(string $phone, string $code): bool
    {
        $apiKey = config('services.textbee.key');

        if (blank($apiKey)) {
            Log::info('TextBee API key is not configured. Phone verification code generated.', [
                'phone' => $phone,
                'code' => $code,
            ]);

            return true;
        }

        $message = 'Your PUP Lopez Van Transport verification code is '.$code.'. It expires in '.self::CODE_LIFETIME_MINUTES.' minutes.';

        try {
            $response = Http::withHeaders(['x-api-key' => $apiKey])
                ->acceptJson()
                ->asJson()
                ->connectTimeout(3)
                ->timeout(8)
                ->post(rtrim((string) config('services.textbee.base_url'), '/').'/gateway/send-sms', array_filter([
                    'recipients' => [$this->toInternationalPhone($phone)],
                    'message' => $message,
                    'deviceId' => config('services.textbee.device_id'),
                ]));
        } catch (Throwable $exception) {
            Log::error('TextBee SMS request failed.', [
                'phone' => $phone,
                'message' => $exception->getMessage(),
            ]);

            return false;
        }

        if (! $response->successful() || data_get($response->json(), 'data.success') !== true) {
            Log::error('TextBee rejected the SMS request.', [
                'phone' => $phone,
                'status' => $response->status(),
                'body' => $response->json(),
            ]);

            return false;
        }

        return true;
    }

    private function generateCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    /**
     * @param  array<string, mixed>  $pending
     */
    private function isExpired(array $pending): bool
    {
        return now()->timestamp > (int) ($pending['expires_at'] ?? 0);
    }

    private function maskPhone(string $phone): string
    {
        return substr($phone, 0, 4).'***'.substr($phone, -4);
    }

    private function toInternationalPhone(string $phone): string
    {
        return '+63'.substr($phone, 1);
    }

    private function allowsLocalSmsFallback(): bool
    {
        return app()->environment(['local', 'testing']);
    }

    private function shouldExposeDemoCode(): bool
    {
        return blank(config('services.textbee.key')) && $this->allowsLocalSmsFallback();
    }

    private function redirectAuthenticatedUser(): RedirectResponse
    {
        $user = Auth::user();

        return redirect()->intended(
            $user->isAdmin() ? route('admin.dashboard') : route('reservations.my')
        );
    }
}
