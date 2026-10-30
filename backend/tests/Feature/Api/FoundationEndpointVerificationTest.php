<?php

namespace Tests\Feature\Api;

use App\Models\LicenseKey;
use App\Services\License\LicenseIntegrityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoundationEndpointVerificationTest extends TestCase
{
    use RefreshDatabase;

    private LicenseKey $license;

    protected function setUp(): void
    {
        parent::setUp();

        $this->license = LicenseKey::create([
            'key' => 'AJP-FOUNDATION-VERIFICATION',
            'expired_date' => '2027-09-02',
            'type_signature' => 'production',
            'company_name' => 'PT AJP Foundation Verification',
            'is_active' => true,
            'is_trial' => false,
            'bind_domain' => null,
            'bind_ip' => null,
            'ecrt' => '',
        ]);

        app(LicenseIntegrityService::class)
            ->refresh($this->license);
    }

    private function licenseHeaders(): array
    {
        return [
            'X-License-Key' => $this->license->key,
        ];
    }

    public function test_valid_request_returns_standard_success_response(): void
    {
        $response = $this->withHeaders(
            $this->licenseHeaders()
        )->postJson(
            '/api/v1/foundation/test',
            [
                'message' => 'Foundation endpoint verification.',
            ],
            [
                'Accept' => 'application/json',
            ],
        );

        $response->assertStatus(200);

        $response->assertJsonStructure([
            'data',
            'meta' => [
                'api_version',
                'timestamp',
                'request_id',
            ],
        ]);

        $payload = $response->json();

        $this->assertSame(
            'Foundation endpoint verification.',
            $payload['data']['message']
        );

        $this->assertSame(
            'v1',
            $payload['meta']['api_version']
        );

        $this->assertNotEmpty(
            $payload['meta']['request_id']
        );

        $this->assertArrayNotHasKey(
            'error',
            $payload
        );
    }

    public function test_invalid_request_returns_standard_validation_response(): void
    {
        $response = $this->withHeaders(
            $this->licenseHeaders()
        )->postJson(
            '/api/v1/foundation/test',
            [],
            [
                'Accept' => 'application/json',
            ],
        );

        $response->assertStatus(422);

        $response->assertJsonStructure([
            'error' => [
                'code',
                'message',
                'details',
            ],
            'meta' => [
                'api_version',
                'timestamp',
                'request_id',
            ],
        ]);

        $payload = $response->json();

        $this->assertSame(
            'VALIDATION_ERROR',
            $payload['error']['code']
        );

        $this->assertNotEmpty(
            $payload['error']['details']
        );

        $this->assertSame(
            'v1',
            $payload['meta']['api_version']
        );

        $this->assertNotEmpty(
            $payload['meta']['request_id']
        );

        $this->assertArrayNotHasKey(
            'data',
            $payload
        );
    }

    public function test_wrong_http_method_returns_standard_error_response(): void
    {
        $response = $this->getJson(
            '/api/v1/foundation/test',
            [
                'Accept' => 'application/json',
            ],
        );

        $response->assertStatus(405);

        $response->assertJsonStructure([
            'error' => [
                'code',
                'message',
            ],
            'meta' => [
                'api_version',
                'timestamp',
                'request_id',
            ],
        ]);

        $payload = $response->json();

        $this->assertSame(
            'METHOD_NOT_ALLOWED',
            $payload['error']['code']
        );

        $this->assertNotEmpty(
            $payload['meta']['request_id']
        );
    }

    public function test_unknown_route_returns_standard_not_found_response(): void
    {
        $response = $this->getJson(
            '/api/v1/foundation/route-does-not-exist',
            [
                'Accept' => 'application/json',
            ],
        );

        $response->assertStatus(404);

        $response->assertJsonStructure([
            'error' => [
                'code',
                'message',
            ],
            'meta' => [
                'api_version',
                'timestamp',
                'request_id',
            ],
        ]);

        $payload = $response->json();

        $this->assertSame(
            'RESOURCE_NOT_FOUND',
            $payload['error']['code']
        );

        $this->assertNotEmpty(
            $payload['meta']['request_id']
        );
    }

    public function test_internal_exception_returns_sanitized_server_error(): void
    {
        $response = $this->getJson(
            '/api/v1/testing/exception-log',
            [
                'Accept' => 'application/json',
            ],
        );

        $response->assertStatus(500);

        $response->assertJsonStructure([
            'error' => [
                'code',
                'message',
            ],
            'meta' => [
                'api_version',
                'timestamp',
                'request_id',
            ],
        ]);

        $payload = $response->json();

        $this->assertSame(
            'INTERNAL_SERVER_ERROR',
            $payload['error']['code']
        );

        $this->assertSame(
            'Terjadi kesalahan pada server.',
            $payload['error']['message']
        );

        $this->assertStringNotContainsString(
            'Database connection failed internally.',
            json_encode($payload)
        );

        $this->assertNotEmpty(
            $payload['meta']['request_id']
        );
    }
}
