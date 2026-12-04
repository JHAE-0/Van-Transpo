<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class TextBeeSmsService
{
    /**
     * Send an SMS message via TextBee (or log locally when no API key is configured).
     */
    public function send(string $phone, string $message, string $context = 'SMS'): bool
    {
        $apiKey = config('services.textbee.key');

        if (blank($apiKey)) {
            Log::info("TextBee API key is not configured. {$context} logged locally.", [
                'phone' => $phone,
                'message' => $message,
            ]);

            return true;
        }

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
                'context' => $context,
                'phone' => $phone,
                'message' => $exception->getMessage(),
            ]);

            return false;
        }

        if (! $response->successful() || data_get($response->json(), 'data.success') !== true) {
            Log::error('TextBee rejected the SMS request.', [
                'context' => $context,
                'phone' => $phone,
                'status' => $response->status(),
                'body' => $response->json(),
            ]);

            return false;
        }

        return true;
    }

    public function generateCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    public function maskPhone(string $phone): string
    {
        if (strlen($phone) < 8) {
            return $phone;
        }

        return substr($phone, 0, 4).'***'.substr($phone, -4);
    }

    public function allowsLocalSmsFallback(): bool
    {
        return app()->environment(['local', 'testing']);
    }

    public function shouldExposeDemoCode(): bool
    {
        return blank(config('services.textbee.key')) && $this->allowsLocalSmsFallback();
    }

    private function toInternationalPhone(string $phone): string
    {
        if (str_starts_with($phone, '+')) {
            return $phone;
        }

        if (str_starts_with($phone, '0')) {
            return '+63'.substr($phone, 1);
        }

        return '+'.$phone;
    }
}
