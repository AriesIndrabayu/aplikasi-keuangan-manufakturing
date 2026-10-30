<?php

namespace Tests\Feature\Api;

use App\Models\LicenseKey;
use App\Services\License\LicenseIntegrityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoundationApiTest extends TestCase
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

    public function test_foundation_endpoint_accepts_valid_request(): void
    {
        $response = $this->withHeaders(
            $this->licenseHeaders()
        )->postJson(
            '/api/v1/foundation/test',
            [
                'message' => 'API Foundation Test',
            ]
        );

        $response->assertStatus(200);

        $response->assertJsonStructure([
            'data' => [
                'message',
                'processed',
            ],
            'meta' => [
                'api_version',
                'timestamp',
                'request_id',
            ],
        ]);

        $response->assertJson([
            'data' => [
                'message' => 'API Foundation Test',
                'processed' => true,
            ],
            'meta' => [
                'api_version' => 'v1',
            ],
        ]);

        $this->assertArrayNotHasKey(
            'data',
            $response->json('data')
        );
    }

    public function test_foundation_endpoint_rejects_invalid_request(): void
    {
        $response = $this->withHeaders(
            $this->licenseHeaders()
        )->postJson(
            '/api/v1/foundation/test',
            []
        );

        $response->assertStatus(422);
    }

    public function test_foundation_endpoint_uses_post_method(): void
    {
        $response = $this->withHeaders(
            $this->licenseHeaders()
        )->getJson(
            '/api/v1/foundation/test'
        );

        $response->assertStatus(405);
    }
}
