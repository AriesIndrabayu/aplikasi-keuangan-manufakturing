<?php

namespace Tests\Feature\Api;

use App\Models\LicenseKey;
use App\Services\License\LicenseIntegrityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResourceSecurityExposureTest extends TestCase
{
    use RefreshDatabase;

    private LicenseKey $license;

    protected function setUp(): void
    {
        parent::setUp();

        $this->license = LicenseKey::create([
            'key' => 'AJP-FOUNDATION-TEST',
            'expired_date' => '2027-09-02',
            'type_signature' => 'production',
            'company_name' => 'PT AJP Foundation Test',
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

    public function test_foundation_api_does_not_expose_internal_fields(): void
    {
        $response = $this->withHeaders(
            $this->licenseHeaders()
        )->postJson(
            '/api/v1/foundation/test',
            [
                'message' => 'Security exposure test',
            ]
        );

        $response->assertSuccessful();

        $response->assertJsonStructure([
            'data',
            'meta' => [
                'api_version',
                'timestamp',
                'request_id',
            ],
        ]);

        $payload = $response->json();

        $this->assertArrayNotHasKey(
            'password',
            $payload['data']
        );

        $this->assertArrayNotHasKey(
            'token',
            $payload['data']
        );

        $this->assertArrayNotHasKey(
            'api_key',
            $payload['data']
        );

        $this->assertArrayNotHasKey(
            'internal_status',
            $payload['data']
        );
    }

    public function test_resource_response_does_not_duplicate_meta_inside_data(): void
    {
        $response = $this->withHeaders(
            $this->licenseHeaders()
        )->postJson(
            '/api/v1/foundation/test',
            [
                'message' => 'Resource security test',
            ]
        );

        $response->assertSuccessful();

        $payload = $response->json();

        $this->assertArrayHasKey(
            'data',
            $payload
        );

        $this->assertArrayHasKey(
            'meta',
            $payload
        );

        $this->assertArrayNotHasKey(
            'api_version',
            $payload['data']
        );

        $this->assertArrayNotHasKey(
            'timestamp',
            $payload['data']
        );

        $this->assertArrayNotHasKey(
            'request_id',
            $payload['data']
        );
    }
}
