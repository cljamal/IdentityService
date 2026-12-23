<?php

namespace App\Listeners\Notifications;

use App\Actions\Auth\RenderOtpSmsAction;
use App\Auth\Strategies\PhoneOtpStrategy;
use App\Events\Notifications\OtpCodeDeliveryRequested;
use App\Notifications\Otp\EmailNotifier;
use App\Notifications\Otp\OtpChannel;
use App\Notifications\Otp\OtpPurpose;
use App\Notifications\Otp\SmsNotifier;

/**
 * The only place responsible for actually getting a code to someone.
 * Swapping LoggingSmsNotifier/LoggingEmailNotifier for a real gateway in
 * AppServiceProvider is the only change a real integration needs — this
 * listener, the events, and every OTP call site stay untouched.
 */
final readonly class DeliverOtpCode
{
    public function __construct(
        private SmsNotifier $sms,
        private EmailNotifier $email,
    ) {}

    public function handle(OtpCodeDeliveryRequested $event): void
    {
        // Test numbers log in and confirm deletion with 1111; a real call/SMS would only cost money.
        if ($event->destination->channel === OtpChannel::Phone
            && in_array($event->purpose, [OtpPurpose::Login, OtpPurpose::AccountDeletion], true)
            && PhoneOtpStrategy::isTestPhone($event->destination->contact)) {
            return;
        }

        match ($event->destination->channel) {
            OtpChannel::Phone => $this->sms->notify($event->destination->contact, RenderOtpSmsAction::run($event->code, $event->sms), $event->purpose, $event->code),
            OtpChannel::Email => $this->email->notify($event->destination->contact, $event->code, $event->purpose),
        };
    }
}
