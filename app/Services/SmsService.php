<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmsService
{
    /**
     * Normalize Philippine mobile numbers to 09XXXXXXXXX format.
     */
    public static function normalizePhNumber(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if (str_starts_with($digits, '63') && strlen($digits) === 12) {
            $digits = '0' . substr($digits, 2);
        } elseif (str_starts_with($digits, '9') && strlen($digits) === 10) {
            $digits = '0' . $digits;
        }

        return $digits;
    }

    /**
     * Mask a mobile number for UI display (e.g., 0917****567).
     */
    public static function maskNumber(string $normalizedPhone): string
    {
        if (strlen($normalizedPhone) < 7) {
            return $normalizedPhone;
        }

        return substr($normalizedPhone, 0, 4) . '****' . substr($normalizedPhone, -3);
    }

    /**
     * Send an SMS via Semaphore / iProgSMS, or log locally if no API key is configured.
     *
     * @return array{sent: bool, simulated: bool, message: string}
     */
    public function send(string $phoneNumber, string $message): array
    {
        $normalized = self::normalizePhNumber($phoneNumber);
        $provider   = strtolower((string) env('SMS_PROVIDER', 'semaphore'));
        $apiKey     = trim((string) env('SMS_API_KEY', ''));
        $senderName = trim((string) env('SMS_SENDER_NAME', 'WangjeeTime'));

        if ($apiKey === '') {
            Log::info("[WangjeeTime SMS Simulation] To: {$normalized} | Message: {$message}");

            return [
                'sent'      => true,
                'simulated' => true,
                'message'   => 'SMS simulated locally (no SMS_API_KEY set in .env).',
            ];
        }

        try {
            if ($provider === 'iprogsms') {
                $response = Http::timeout(10)->post('https://sms.iprogtech.com/api/v1/sms_messages', [
                    'api_token'    => $apiKey,
                    'phone_number' => $normalized,
                    'message'      => $message,
                ]);
            } else {
                // Default: Semaphore PH API
                $payload = [
                    'apikey'  => $apiKey,
                    'number'  => $normalized,
                    'message' => $message,
                ];
                if ($senderName !== '') {
                    $payload['sendername'] = $senderName;
                }

                $response = Http::timeout(10)->asForm()->post('https://api.semaphore.co/api/v4/messages', $payload);
            }

            if ($response->successful()) {
                return [
                    'sent'      => true,
                    'simulated' => false,
                    'message'   => 'SMS sent successfully.',
                ];
            }

            Log::error('[WangjeeTime SMS Error] ' . $response->body());

            return [
                'sent'      => false,
                'simulated' => false,
                'message'   => 'SMS gateway failed to send message. Please try again.',
            ];
        } catch (\Throwable $e) {
            Log::error('[WangjeeTime SMS Exception] ' . $e->getMessage());

            return [
                'sent'      => false,
                'simulated' => false,
                'message'   => 'Unable to reach SMS service. Check your internet connection.',
            ];
        }
    }
}