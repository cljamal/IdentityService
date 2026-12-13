<?php

namespace Tests\Feature\Auth;

use App\Exceptions\Auth\OtpDeliveryFailedException;
use App\Notifications\Otp\LoggingSmsNotifier;
use App\Notifications\Otp\OtpPurpose;
use App\Notifications\Otp\SmsNotifier;
use App\Notifications\Otp\UCallerSmsNotifier;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

final class OtpDriverTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['otp.ucaller.key' => 'secret-key', 'otp.ucaller.service_id' => '42']);
    }

    public function test_driver_is_selected_by_config(): void
    {
        config(['otp.driver' => 'ucaller']);
        $this->assertInstanceOf(UCallerSmsNotifier::class, app(SmsNotifier::class));

        config(['otp.driver' => 'log']);
        $this->assertInstanceOf(LoggingSmsNotifier::class, app(SmsNotifier::class));
    }

    public function test_ucaller_sends_our_code_to_init_call(): void
    {
        Http::fake(['*' => Http::response(['status' => true, 'code' => '4321'])]);

        (new UCallerSmsNotifier)->notify('+998901234567', 'text', OtpPurpose::Login, '4321');

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/initCall')
            && $r->hasHeader('Authorization', 'Bearer secret-key.42')
            && $r['phone'] === 998901234567
            && $r['code'] === '4321');
    }

    public function test_ucaller_error_throws_and_does_not_log_the_key(): void
    {
        Http::fake(['*' => Http::response(['status' => false, 'code' => 1002, 'error' => 'no money'])]);
        Log::shouldReceive('error')->once()->withArgs(fn ($m, $ctx = []) => ! str_contains(json_encode([$m, $ctx]), 'secret-key'));

        try {
            (new UCallerSmsNotifier)->notify('998901234567', 'text', OtpPurpose::Login, '4321');
            $this->fail('Expected OtpDeliveryFailedException');
        } catch (OtpDeliveryFailedException $e) {
            $this->assertSame(502, $e->statusCode());
        }
    }

    public function test_log_driver_writes_to_log(): void
    {
        Log::shouldReceive('info')->once()->with('[sms:login] 998901234567: text');

        (new LoggingSmsNotifier)->notify('998901234567', 'text', OtpPurpose::Login, '1111');
    }
}
