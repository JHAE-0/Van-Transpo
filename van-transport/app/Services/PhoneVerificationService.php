<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PhoneVerificationService
{
    public const CODE_LIFETIME_MINUTES = 10;

    public const MAX_ATTEMPTS = 5;

    public const RESEND_COOLDOWN_SECONDS = 60;

    public function __construct(private readonly TextBeeSmsService $smsService) {}

    /**
     * Send a verification code and store the pending registration payload in session.
     *
     * @param  array<string, mixed>  $payload
     * @return array{sent: bool, usedFallback: bool, maskedPhone: string}
     */
    public function begin(Request $request, string $sessionKey, array $payload, string $phone, string $smsContext): array
    {
        $code = $this->smsService->generateCode();
        $smsSent = $this->sendCode($phone, $code, $smsContext);
        $isLocal = $this->smsService->allowsLocalSmsFallback();
        $smsConfigured = filled(config('services.textbee.key'));

        if ((! $smsSent || ! $smsConfigured) && ! $isLocal) {
            return [
                'sent' => false,
                'usedFallback' => false,
                'maskedPhone' => $this->smsService->maskPhone($phone),
            ];
        }

        $usedFallback = $isLocal && (! $smsSent || ! $smsConfigured);

        if ($usedFallback && ! $smsSent) {
            Log::warning('TextBee SMS failed; using local verification code fallback.', [
                'context' => $smsContext,
                'phone' => $phone,
                'code' => $code,
            ]);
        }

        $request->session()->put($sessionKey, array_merge($payload, [
            'phone' => $phone,
            'code' => $code,
            'expires_at' => now()->addMinutes(self::CODE_LIFETIME_MINUTES)->timestamp,
            'attempts' => 0,
            'last_sent_at' => now()->timestamp,
            'fallback' => $usedFallback,
        ]));

        return [
            'sent' => true,
            'usedFallback' => $usedFallback,
            'maskedPhone' => $this->smsService->maskPhone($phone),
        ];
    }

    /**
     * Read active pending verification data or return an error reason if missing/expired.
     *
     * @return array{pending: ?array<string, mixed>, error: ?string}
     */
    public function currentPending(Request $request, string $sessionKey): array
    {
        $pending = $request->session()->get($sessionKey);

        if (! is_array($pending)) {
            return [
                'pending' => null,
                'error' => 'Please register first to receive a verification code.',
            ];
        }

        if ($this->isExpired($pending)) {
            $request->session()->forget($sessionKey);

            return [
                'pending' => null,
                'error' => 'Your verification code expired. Please register again.',
            ];
        }

        return [
            'pending' => $pending,
            'error' => null,
        ];
    }

    /**
     * Validate a submitted 6-digit verification code against the pending session entry.
     *
     * @return array{status: 'verified'|'expired'|'too_many_attempts'|'invalid', pending: ?array<string, mixed>, message: ?string}
     */
    public function verifyCode(Request $request, string $sessionKey, string $submittedCode): array
    {
        $state = $this->currentPending($request, $sessionKey);
        if ($state['pending'] === null) {
            return [
                'status' => 'expired',
                'pending' => null,
                'message' => $state['error'],
            ];
        }

        $pending = $state['pending'];

        if ((int) ($pending['attempts'] ?? 0) >= self::MAX_ATTEMPTS) {
            $request->session()->forget($sessionKey);

            return [
                'status' => 'too_many_attempts',
                'pending' => null,
                'message' => 'Too many incorrect attempts. Please register again.',
            ];
        }

        if (! hash_equals((string) ($pending['code'] ?? ''), $submittedCode)) {
            $pending['attempts'] = (int) ($pending['attempts'] ?? 0) + 1;
            $request->session()->put($sessionKey, $pending);

            return [
                'status' => 'invalid',
                'pending' => $pending,
                'message' => 'The verification code is incorrect. Please try again.',
            ];
        }

        return [
            'status' => 'verified',
            'pending' => $pending,
            'message' => null,
        ];
    }

    /**
     * Resend a fresh verification code while enforcing the cooldown window.
     *
     * @return array{status: 'sent'|'expired'|'cooldown'|'failed', usedFallback: bool, maskedPhone: ?string, message: ?string}
     */
    public function resend(Request $request, string $sessionKey, string $smsContext): array
    {
        $state = $this->currentPending($request, $sessionKey);
        if ($state['pending'] === null) {
            return [
                'status' => 'expired',
                'usedFallback' => false,
                'maskedPhone' => null,
                'message' => $state['error'],
            ];
        }

        $pending = $state['pending'];
        $phone = (string) ($pending['phone'] ?? '');

        if (now()->timestamp - (int) ($pending['last_sent_at'] ?? 0) < self::RESEND_COOLDOWN_SECONDS) {
            return [
                'status' => 'cooldown',
                'usedFallback' => false,
                'maskedPhone' => $this->smsService->maskPhone($phone),
                'message' => 'Please wait a minute before requesting another code.',
            ];
        }

        $code = $this->smsService->generateCode();
        $smsSent = $this->sendCode($phone, $code, $smsContext);
        $isLocal = $this->smsService->allowsLocalSmsFallback();
        $smsConfigured = filled(config('services.textbee.key'));

        if ((! $smsSent || ! $smsConfigured) && ! $isLocal) {
            return [
                'status' => 'failed',
                'usedFallback' => false,
                'maskedPhone' => $this->smsService->maskPhone($phone),
                'message' => 'We could not send a new verification code. Please try again.',
            ];
        }

        $usedFallback = $isLocal && (! $smsSent || ! $smsConfigured);

        if ($usedFallback && ! $smsSent) {
            Log::warning('TextBee SMS failed; using local verification code fallback.', [
                'context' => $smsContext,
                'phone' => $phone,
                'code' => $code,
            ]);
        }

        $pending['code'] = $code;
        $pending['expires_at'] = now()->addMinutes(self::CODE_LIFETIME_MINUTES)->timestamp;
        $pending['attempts'] = 0;
        $pending['last_sent_at'] = now()->timestamp;
        $pending['fallback'] = $usedFallback;
        $request->session()->put($sessionKey, $pending);

        return [
            'status' => 'sent',
            'usedFallback' => $usedFallback,
            'maskedPhone' => $this->smsService->maskPhone($phone),
            'message' => $usedFallback
                ? 'TextBee could not send an SMS, so a demo verification code is shown below.'
                : 'A new verification code was sent to '.$this->smsService->maskPhone($phone).'.',
        ];
    }

    /**
     * @param  array<string, mixed>  $pending
     */
    public function shouldShowDemoCode(array $pending): bool
    {
        return $this->smsService->allowsLocalSmsFallback()
            && ((bool) ($pending['fallback'] ?? false) || $this->smsService->shouldExposeDemoCode());
    }

    public function maskPhone(string $phone): string
    {
        return $this->smsService->maskPhone($phone);
    }

    /**
     * @param  array<string, mixed>  $pending
     */
    private function isExpired(array $pending): bool
    {
        return now()->timestamp > (int) ($pending['expires_at'] ?? 0);
    }

    private function sendCode(string $phone, string $code, string $context): bool
    {
        $message = 'Your PUP Lopez Van Transport verification code is '.$code.'. It expires in '.self::CODE_LIFETIME_MINUTES.' minutes.';

        return $this->smsService->send($phone, $message, $context);
    }
}
