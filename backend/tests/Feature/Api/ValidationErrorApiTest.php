<?php

namespace Tests\Feature\Api;

use App\Models\LicenseKey;
use App\Services\License\LicenseIntegrityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ValidationErrorApiTest extends TestCase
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

    public function test_validation_error_returns_standard_api_response(): void
    {
        $response = $this->withHeaders(
            $this->licenseHeaders()
        )->postJson(
            '/api/v1/foundation/test',
            []
        );

        $response->assertStatus(422);

        $response->assertJson([
            'error' => [
                'code' => 'VALIDATION_ERROR',
                'message' => 'Data yang dikirim tidak valid.',
            ],
        ]);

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

        $details = $response->json('error.details');

        $this->assertArrayHasKey(
            'message',
            $details
        );

        $this->assertIsArray(
            $details['message']
        );

        $this->assertNotEmpty(
            $details['message']
        );

        $this->assertArrayNotHasKey(
            'exception',
            $response->json()
        );

        $this->assertArrayNotHasKey(
            'file',
            $response->json()
        );

        $this->assertArrayNotHasKey(
            'line',
            $response->json()
        );

        $this->assertArrayNotHasKey(
            'trace',
            $response->json()
        );
    }
}
