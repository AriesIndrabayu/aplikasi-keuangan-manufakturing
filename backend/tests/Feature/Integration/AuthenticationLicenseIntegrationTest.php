<?php

namespace Tests\Feature\Integration;

use App\Models\DeveloperCredential;
use App\Models\LicenseKey;
use App\Support\Security\DeveloperBodyHash;
use App\Support\Security\DeveloperCanonicalRequest;
use App\Support\Security\DeveloperNonce;
use App\Support\Security\DeveloperSignature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AuthenticationLicenseIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private const DEVELOPER_KEY = 'AJP-DEVELOPER-01';

    private const DEVELOPER_SECRET =
        '0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'developer.key' => self::DEVELOPER_KEY,
            'developer.bootstrap_secret' => self::DEVELOPER_SECRET,
            'developer.signature_ttl' => 300,
            'developer.clock_skew' => 30,
        ]);
    }

    /**
     * Seed developer credential.
     */
    private function seedDeveloperCredential(): DeveloperCredential
    {
        return DeveloperCredential::create([
            'developer_key' => self::DEVELOPER_KEY,
            'name' => 'AJP Developer',
            'password' => Hash::make('Developer@12345'),
            'developer_secret' => self::DEVELOPER_SECRET,
            'is_active' => true,
        ]);
    }

    /**
     * Create a valid signed B2B request.
     */
    private function signedHeaders(
        string $method,
        string $path,
        string $body = '{}',
        ?string $timestamp = null,
        ?string $nonce = null,
    ): array {
        $timestamp ??= (string) now()->timestamp;
        $nonce ??= DeveloperNonce::generate();

        $bodyHash = DeveloperBodyHash::calculate($body);

        $canonicalRequest = DeveloperCanonicalRequest::build(
            method: $method,
            path: $path,
            timestamp: $timestamp,
            nonce: $nonce,
            bodyHash: $bodyHash,
        );

        $signature = DeveloperSignature::generate(
            $canonicalRequest,
            self::DEVELOPER_SECRET,
        );

        return [
            'X-Developer-Key' => self::DEVELOPER_KEY,
            'X-Developer-Timestamp' => $timestamp,
            'X-Developer-Nonce' => $nonce,
            'X-Developer-Body-Hash' => $bodyHash,
            'X-Developer-Signature' => $signature,
        ];
    }

    public function test_complete_authentication_and_license_lifecycle(): void
    {
        /*
        |--------------------------------------------------------------------------
        | 1. Seed
        |--------------------------------------------------------------------------
        */

        $developer = $this->seedDeveloperCredential();

        $this->assertDatabaseHas(
            'developer_credentials',
            [
                'developer_key' => self::DEVELOPER_KEY,
                'is_active' => 1,
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | 2. Authentication
        |--------------------------------------------------------------------------
        */

        $loginResponse = $this->postJson(
            '/api/v1/developer/auth/login',
            [
                'developer_key' => self::DEVELOPER_KEY,
                'password' => 'Developer@12345',
            ]
        );

        $loginResponse->assertSuccessful();

        /*
        |--------------------------------------------------------------------------
        | 3. Generate License
        |--------------------------------------------------------------------------
        */

        $licensePayload = [
            'company_name' => 'PT AJP Integration',
            'type_signature' => 'production',
            'expired_date' => '2027-12-31',
        ];

        $licenseBody = json_encode(
            $licensePayload,
            JSON_THROW_ON_ERROR
        );

        $generateResponse = $this->withHeaders(
            $this->signedHeaders(
                method: 'POST',
                path: '/api/v1/licenses',
                body: $licenseBody,
            )
        )->postJson(
            '/api/v1/licenses',
            $licensePayload
        );

        $generateResponse->assertCreated();

        $licenseResponse = $generateResponse->json('data');

        $this->assertIsArray($licenseResponse);
        $this->assertNotEmpty($licenseResponse['key'] ?? null);

        $license = LicenseKey::query()
            ->where('key', $licenseResponse['key'])
            ->firstOrFail();

        $this->assertTrue($license->is_active);
        $this->assertFalse($license->is_trial);

        /*
        |--------------------------------------------------------------------------
        | 4. Tenant Provisioning
        |--------------------------------------------------------------------------
        */

        Http::fake([
            'https://tenant.example.com/api/v1/tenant/provision' => Http::response([
                'data' => [
                    'status' => 'provisioned',
                ],
            ], 200),
        ]);

        $provisionPayload = [
            'license_key' => $license->key,
            'tenant_url' => 'https://tenant.example.com',
        ];

        $provisionBody = json_encode(
            $provisionPayload,
            JSON_THROW_ON_ERROR
        );

        $provisionResponse = $this->withHeaders(
            $this->signedHeaders(
                method: 'POST',
                path: '/api/v1/tenant/provision',
                body: $provisionBody,
            )
        )->postJson(
            '/api/v1/tenant/provision',
            $provisionPayload
        );

        $provisionResponse->assertSuccessful();

        Http::assertSent(function ($request) use ($license) {
            return $request->url()
                === 'https://tenant.example.com/api/v1/tenant/provision'
                && $request['license_key'] === $license->key;
        });

        /*
        |--------------------------------------------------------------------------
        | 5. Renew
        |--------------------------------------------------------------------------
        */

        $renewPayload = [
            'expired_date' => '2028-12-31',
        ];

        $renewBody = json_encode(
            $renewPayload,
            JSON_THROW_ON_ERROR
        );

        $renewResponse = $this->withHeaders(
            $this->signedHeaders(
                method: 'POST',
                path: "/api/v1/licenses/{$license->id}/renew",
                body: $renewBody,
            )
        )->postJson(
            "/api/v1/licenses/{$license->id}/renew",
            $renewPayload
        );

        $renewResponse->assertSuccessful();

        $license->refresh();

        $this->assertSame(
            '2028-12-31',
            $license->expired_date->format('Y-m-d')
        );

        $this->assertTrue($license->is_active);

        /*
        |--------------------------------------------------------------------------
        | 6. Suspend
        |--------------------------------------------------------------------------
        */

        $suspendPayload = [];

        $suspendBody = json_encode(
            $suspendPayload,
            JSON_THROW_ON_ERROR
        );

        $suspendResponse = $this->withHeaders(
            $this->signedHeaders(
                method: 'POST',
                path: "/api/v1/licenses/{$license->id}/suspend",
                body: $suspendBody,
            )
        )->postJson(
            "/api/v1/licenses/{$license->id}/suspend",
            $suspendPayload
        );

        $suspendResponse->assertSuccessful();

        $license->refresh();

        $this->assertFalse($license->is_active);

        /*
        |--------------------------------------------------------------------------
        | 7. Validation
        |--------------------------------------------------------------------------
        */

        $validationResponse = $this->withHeaders([
            'X-License-Key' => $license->key,
        ])->postJson(
            '/api/v1/foundation/test',
            []
        );

        $validationResponse->assertStatus(403);

        $license->refresh();

        $this->assertFalse($license->is_active);

        /*
        |--------------------------------------------------------------------------
        | Final Assertions
        |--------------------------------------------------------------------------
        */

        $this->assertDatabaseHas(
            'license_key',
            [
                'id' => $license->id,
                'key' => $license->key,
                'is_active' => 0,
                'company_name' => 'PT AJP Integration',
                'type_signature' => 'production',
            ]
        );

        $this->assertNotEmpty($developer->developer_secret);
    }
}
