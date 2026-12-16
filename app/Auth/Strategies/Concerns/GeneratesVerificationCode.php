<?php

namespace App\Auth\Strategies\Concerns;

trait GeneratesVerificationCode
{
    private function generateCode(?string $phone = null): string
    {
        if ($phone !== null && self::isTestPhone($phone)) {
            return '1111';
        }

        return (string) random_int(1000, 9999);
    }

    public static function isTestPhone(string $phone): bool
    {
        return in_array(preg_replace('/\D/', '', $phone), config('otp.test_phones', []), true);
    }
}
