<?php

namespace App\Exceptions\Auth;

final class OtpDeliveryFailedException extends AuthException
{
    public function __construct()
    {
        parent::__construct('OTP delivery failed.');
    }

    public function errorCode(): AuthErrorCode
    {
        return AuthErrorCode::OtpDeliveryFailed;
    }

    public function statusCode(): int
    {
        return 502;
    }
}
