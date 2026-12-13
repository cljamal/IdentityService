<?php

namespace App\Notifications\Otp;

use App\Exceptions\Auth\OtpDeliveryFailedException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Flash call via uCaller: we choose the 4-digit code, uCaller calls the
 * phone from a number ending with it. The SMS text is not used.
 */
final class UCallerSmsNotifier implements SmsNotifier
{
    public function notify(string $phone, string $message, OtpPurpose $purpose, string $code): void
    {
        $key = (string) config('otp.ucaller.key');
        $serviceId = (string) config('otp.ucaller.service_id');

        try {
            $response = Http::withToken("{$key}.{$serviceId}")
                ->timeout(10)
                ->asJson()
                ->post(config('otp.ucaller.url').'/initCall', [
                    'phone' => (int) preg_replace('/\D/', '', $phone),
                    'code' => $code,
                ]);
        } catch (Throwable $e) {
            Log::error('[ucaller] request failed: '.get_class($e));

            throw new OtpDeliveryFailedException;
        }

        if (! $response->ok() || $response->json('status') !== true) {
            Log::error('[ucaller] initCall rejected', [
                'http' => $response->status(),
                'code' => $response->json('code'),
                'error' => $response->json('error'),
            ]);

            throw new OtpDeliveryFailedException;
        }
    }
}
