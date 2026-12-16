<?php

namespace Tests\Feature\Auth;

use App\Models\Client;
use App\Repositories\Contracts\OtpRepositoryInterface;
use Database\Factories\ClientFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Fakes\FakeOtpRepository;
use Tests\TestCase;

final class OtpTestPhonesTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_listed_phones_get_1111_and_no_call(): void
    {
        config([
            'otp.driver' => 'ucaller',
            'otp.ucaller.key' => 'k',
            'otp.ucaller.service_id' => '1',
            'otp.test_phones' => ['998901112233'],
        ]);
        Http::fake(['*' => Http::response(['status' => true])]);
        $this->app->singleton(OtpRepositoryInterface::class, FakeOtpRepository::class);
        $client = Client::factory()->create();
        $headers = ['X-Client-Id' => $client->client_id, 'X-Client-Secret' => ClientFactory::PLAIN_SECRET];

        $this->withHeaders($headers)->postJson('/api/auth/phone-otp/otp', ['phone' => '998901112233'])->assertOk();
        Http::assertNothingSent();

        /** @var FakeOtpRepository $otp */
        $otp = $this->app->make(OtpRepositoryInterface::class);
        $this->assertSame('1111', $otp->peek("{$client->id}:998901112233"));

        $this->withHeaders($headers)->postJson('/api/auth/phone-otp/otp', ['phone' => '998907770000'])->assertOk();
        Http::assertSentCount(1);
    }
}
