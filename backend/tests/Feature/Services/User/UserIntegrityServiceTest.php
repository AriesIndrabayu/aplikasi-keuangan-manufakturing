<?php

namespace Tests\Feature\Services\User;

use App\Models\User;
use App\Services\User\UserIntegrityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserIntegrityServiceTest extends TestCase
{
    use RefreshDatabase;

    private UserIntegrityService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(UserIntegrityService::class);
    }

    public function test_generate_returns_valid_hmac_sha256_signature(): void
    {
        $user = User::factory()->create();

        $ecrt = $this->service->generate($user);

        $this->assertIsString($ecrt);
        $this->assertSame(64, strlen($ecrt));
        $this->assertTrue(ctype_xdigit($ecrt));
    }

    public function test_payload_is_deterministic(): void
    {
        $user = User::factory()->create();

        $payload1 = $this->service->buildPayload($user);
        $payload2 = $this->service->buildPayload($user);

        $this->assertSame($payload1, $payload2);

        ksort($payload1);
        ksort($payload2);

        $json1 = json_encode(
            $payload1,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );

        $json2 = json_encode(
            $payload2,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );

        $this->assertIsString($json1);
        $this->assertIsString($json2);
        $this->assertSame($json1, $json2);
    }

    public function test_generated_ecrt_validates_successfully(): void
    {
        $user = User::factory()->create();

        $user->ecrt = $this->service->generate($user);

        $this->assertTrue(
            $this->service->validate($user)
        );
    }

    public function test_tampering_protected_attribute_invalidates_ecrt(): void
    {
        $user = User::factory()->create();

        $user->ecrt = $this->service->generate($user);

        $this->assertTrue(
            $this->service->validate($user)
        );

        $user->email = 'tampered@example.com';

        $this->assertFalse(
            $this->service->validate($user)
        );
    }

    public function test_missing_ecrt_is_invalid(): void
    {
        $user = User::factory()->create();

        $user->ecrt = '';

        $this->assertFalse(
            $this->service->validate($user)
        );
    }

    public function test_ecrt_changes_when_protected_attribute_changes(): void
    {
        $user = User::factory()->create();

        $ecrt1 = $this->service->generate($user);

        $user->is_blocked = true;

        $ecrt2 = $this->service->generate($user);

        $this->assertNotSame($ecrt1, $ecrt2);
    }
}
