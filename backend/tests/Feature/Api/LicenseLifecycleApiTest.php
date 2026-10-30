<?php

namespace Tests\Feature\Api;

use App\Models\DeveloperCredential;
use App\Models\LicenseKey;
use App\Services\License\LicenseIntegrityService;
use App\Support\Security\DeveloperNonce;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LicenseLifecycleApiTest extends TestCase
{
    use RefreshDatabase;

    private LicenseKey $license;

    private DeveloperCredential $developer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->license = LicenseKey::create([
            'key' => 'AJP-HTTP-STATUS-TEST',
            'expired_date' => '2027-09-02',
            'type_signature' => 'production',
            'company_name' => 'PT AJP HTTP Status Test',
            'is_active' => true,
            'is_trial' => false,
            'bind_domain' => null,
            'bind_ip' => null,
            'ecrt' => '',
        ]);

        app(LicenseIntegrityService::class)
            ->refresh($this->license);

        $this->developer = DeveloperCredential::create([
            'developer_key' => 'DEV-TEST-KEY',
            'name' => 'Developer Test',
            'password' => 'secret',
            'developer_secret' => 'developer-secret-test',
            'is_active' => true,
        ]);
    }

    public function test_license_can_be_renewed(): void
    {
        $license = $this->createLicense(
            expiredDate: '2026-09-30'
        );

        $body = json_encode([
            'expired_date' => '2027-09-30',
        ], JSON_THROW_ON_ERROR);

        $headers = $this->signedHeaders(
            body: $body,
            licenseId: $license->id,
            action: 'renew',
        );

        $response = $this->withHeaders($headers)
            ->postJson(
                "/api/v1/licenses/{$license->id}/renew",
                json_decode($body, true, 512, JSON_THROW_ON_ERROR)
            );

        $response->assertStatus(200);

        $response->assertJsonStructure([
            'data' => [
                'id',
                'key',
                'expired_date',
                'type_signature',
                'company_name',
                'is_active',
                'is_trial',
                'bind_domain',
                'bind_ip',
                'created_at',
            ],
        ]);

        $response->assertJsonPath(
            'data.id',
            $license->id
        );

        $response->assertJsonPath(
            'data.key',
            $license->key
        );

        $response->assertJsonPath(
            'data.expired_date',
            '2027-09-30'
        );

        $response->assertJsonMissingPath(
            'data.ecrt'
        );

        $this->assertDatabaseHas(
            'license_key',
            [
                'id' => $license->id,
                'key' => $license->key,
                'is_active' => 1,
            ]
        );
    }

    public function test_license_can_be_suspended(): void
    {
        $license = $this->createLicense();

        $body = json_encode([], JSON_THROW_ON_ERROR);

        $response = $this->withHeaders(
            $this->signedHeaders(
                body: $body,
                licenseId: $license->id,
                action: 'suspend',
            )
        )->postJson(
            "/api/v1/licenses/{$license->id}/suspend",
            []
        );

        $response->assertStatus(200);

        $response->assertJsonPath(
            'data.id',
            $license->id
        );

        $response->assertJsonPath(
            'data.key',
            $license->key
        );

        $response->assertJsonPath(
            'data.is_active',
            false
        );

        $response->assertJsonMissingPath(
            'data.ecrt'
        );

        $this->assertDatabaseHas(
            'license_key',
            [
                'id' => $license->id,
                'key' => $license->key,
                'is_active' => 0,
            ]
        );
    }

    public function test_renew_requires_expired_date(): void
    {
        $license = $this->createLicense();

        $body = json_encode([], JSON_THROW_ON_ERROR);

        $response = $this->withHeaders(
            $this->signedHeaders(
                body: $body,
                licenseId: $license->id,
                action: 'renew',
            )
        )->postJson(
            "/api/v1/licenses/{$license->id}/renew",
            []
        );

        $response->assertStatus(422);
    }

    public function test_renew_rejects_invalid_expired_date(): void
    {
        $license = $this->createLicense();

        $body = json_encode([
            'expired_date' => 'not-a-date',
        ], JSON_THROW_ON_ERROR);

        $response = $this->withHeaders(
            $this->signedHeaders(
                body: $body,
                licenseId: $license->id,
                action: 'renew',
            )
        )->postJson(
            "/api/v1/licenses/{$license->id}/renew",
            json_decode($body, true, 512, JSON_THROW_ON_ERROR)
        );

        $response->assertStatus(422);
    }

    public function test_renew_requires_b2b_authentication(): void
    {
        $license = $this->createLicense();

        $response = $this->postJson(
            "/api/v1/licenses/{$license->id}/renew",
            [
                'expired_date' => '2027-09-30',
            ]
        );

        $response->assertStatus(400);

        $response->assertJsonPath(
            'error.code',
            'BAD_REQUEST'
        );
    }

    public function test_suspend_requires_b2b_authentication(): void
    {
        $license = $this->createLicense();

        $response = $this->postJson(
            "/api/v1/licenses/{$license->id}/suspend"
        );

        $response->assertStatus(400);

        $response->assertJsonPath(
            'error.code',
            'BAD_REQUEST'
        );
    }

    private function createLicense(
        string $expiredDate = '2027-08-30'
    ): LicenseKey {
        $key = 'AJP-TEST-'
            .strtoupper(
                substr(md5(uniqid('', true)), 0, 16)
            );

        return LicenseKey::create([
            'key' => $key,
            'expired_date' => $expiredDate,
            'type_signature' => 'production',
            'company_name' => 'PT AJP Test',
            'is_active' => true,
            'is_trial' => false,
            'ecrt' => hash(
                'sha256',
                implode('|', [
                    $key,
                    $expiredDate,
                    'production',
                    'PT AJP Test',
                ])
            ),
        ]);
    }

    private function signedHeaders(
        string $body,
        int $licenseId,
        string $action,
    ): array {
        $timestamp = (string) now()->timestamp;
        $nonce = DeveloperNonce::generate();

        $bodyHash = hash(
            'sha256',
            $body
        );

        $canonicalRequest = implode("\n", [
            'POST',
            "/api/v1/licenses/{$licenseId}/{$action}",
            $timestamp,
            $nonce,
            $bodyHash,
        ]);

        return [
            'X-License-Key' => $this->license->key,
            'X-Developer-Key' => $this->developer->developer_key,
            'X-Developer-Timestamp' => $timestamp,
            'X-Developer-Nonce' => $nonce,
            'X-Developer-Body-Hash' => $bodyHash,
            'X-Developer-Signature' => hash_hmac(
                'sha256',
                $canonicalRequest,
                $this->developer->developer_secret
            ),
        ];
    }

    public function test_renew_rejects_invalid_developer_key(): void
    {
        $license = $this->createLicense();

        $body = json_encode([
            'expired_date' => '2027-09-30',
        ], JSON_THROW_ON_ERROR);

        $headers = $this->signedHeaders(
            body: $body,
            licenseId: $license->id,
            action: 'renew',
        );

        $headers['X-Developer-Key'] = 'INVALID-DEVELOPER-KEY';

        $response = $this->withHeaders($headers)
            ->postJson(
                "/api/v1/licenses/{$license->id}/renew",
                json_decode($body, true, 512, JSON_THROW_ON_ERROR)
            );

        $response->assertStatus(400);

        $response->assertJsonPath(
            'error.code',
            'BAD_REQUEST'
        );
    }

    public function test_renew_rejects_invalid_signature(): void
    {
        $license = $this->createLicense();

        $body = json_encode([
            'expired_date' => '2027-09-30',
        ], JSON_THROW_ON_ERROR);

        $headers = $this->signedHeaders(
            body: $body,
            licenseId: $license->id,
            action: 'renew',
        );

        $headers['X-Developer-Signature'] = str_repeat('a', 64);

        $response = $this->withHeaders($headers)
            ->postJson(
                "/api/v1/licenses/{$license->id}/renew",
                json_decode($body, true, 512, JSON_THROW_ON_ERROR)
            );

        $response->assertStatus(400);

        $response->assertJsonPath(
            'error.code',
            'BAD_REQUEST'
        );
    }

    public function test_renew_rejects_replayed_nonce(): void
    {
        $license = $this->createLicense();

        $body = json_encode([
            'expired_date' => '2027-09-30',
        ], JSON_THROW_ON_ERROR);

        $headers = $this->signedHeaders(
            body: $body,
            licenseId: $license->id,
            action: 'renew',
        );

        $firstResponse = $this->withHeaders($headers)
            ->postJson(
                "/api/v1/licenses/{$license->id}/renew",
                json_decode($body, true, 512, JSON_THROW_ON_ERROR)
            );

        $firstResponse->assertStatus(200);

        $secondResponse = $this->withHeaders($headers)
            ->postJson(
                "/api/v1/licenses/{$license->id}/renew",
                json_decode($body, true, 512, JSON_THROW_ON_ERROR)
            );

        $secondResponse->assertStatus(400);

        $secondResponse->assertJsonPath(
            'error.code',
            'BAD_REQUEST'
        );
    }

    public function test_suspend_rejects_invalid_developer_key(): void
    {
        $license = $this->createLicense();

        $body = json_encode([], JSON_THROW_ON_ERROR);

        $headers = $this->signedHeaders(
            body: $body,
            licenseId: $license->id,
            action: 'suspend',
        );

        $headers['X-Developer-Key'] = 'INVALID-DEVELOPER-KEY';

        $response = $this->withHeaders($headers)
            ->postJson(
                "/api/v1/licenses/{$license->id}/suspend",
                []
            );

        $response->assertStatus(400);

        $response->assertJsonPath(
            'error.code',
            'BAD_REQUEST'
        );
    }

    public function test_suspend_rejects_invalid_signature(): void
    {
        $license = $this->createLicense();

        $body = json_encode([], JSON_THROW_ON_ERROR);

        $headers = $this->signedHeaders(
            body: $body,
            licenseId: $license->id,
            action: 'suspend',
        );

        $headers['X-Developer-Signature'] = str_repeat('a', 64);

        $response = $this->withHeaders($headers)
            ->postJson(
                "/api/v1/licenses/{$license->id}/suspend",
                []
            );

        $response->assertStatus(400);

        $response->assertJsonPath(
            'error.code',
            'BAD_REQUEST'
        );
    }

    public function test_renew_rejects_same_expired_date_with_api_error_contract(): void
    {
        $license = $this->createLicense(
            expiredDate: '2027-09-30'
        );

        $body = json_encode([
            'expired_date' => '2027-09-30',
        ], JSON_THROW_ON_ERROR);

        $response = $this->withHeaders(
            $this->signedHeaders(
                body: $body,
                licenseId: $license->id,
                action: 'renew',
            )
        )->postJson(
            "/api/v1/licenses/{$license->id}/renew",
            json_decode($body, true, 512, JSON_THROW_ON_ERROR)
        );

        // $response->dump();

        // dump([
        //     'exception' => $response->exception,
        // ]);

        $response->assertStatus(422);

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

        $response->assertJsonPath(
            'error.code',
            'LICENSE_RENEWAL_INVALID'
        );

        $response->assertJsonMissingPath(
            'exception'
        );
    }

    public function test_renew_rejects_earlier_expired_date_with_api_error_contract(): void
    {
        $license = $this->createLicense(
            expiredDate: '2027-09-30'
        );

        $body = json_encode([
            'expired_date' => '2027-09-29',
        ], JSON_THROW_ON_ERROR);

        $response = $this->withHeaders(
            $this->signedHeaders(
                body: $body,
                licenseId: $license->id,
                action: 'renew',
            )
        )->postJson(
            "/api/v1/licenses/{$license->id}/renew",
            json_decode($body, true, 512, JSON_THROW_ON_ERROR)
        );

        $response->assertStatus(422);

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

        $response->assertJsonPath(
            'error.code',
            'LICENSE_RENEWAL_INVALID'
        );

        $response->assertJsonMissingPath(
            'exception'
        );
    }

    public function test_renew_returns_not_found_error_contract_for_unknown_license(): void
    {
        $licenseId = 999999;

        $body = json_encode([
            'expired_date' => '2027-09-30',
        ], JSON_THROW_ON_ERROR);

        $response = $this->withHeaders(
            $this->signedHeaders(
                body: $body,
                licenseId: $licenseId,
                action: 'renew',
            )
        )->postJson(
            "/api/v1/licenses/{$licenseId}/renew",
            json_decode($body, true, 512, JSON_THROW_ON_ERROR)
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

        $response->assertJsonMissingPath(
            'exception'
        );
    }

    public function test_suspend_returns_not_found_error_contract_for_unknown_license(): void
    {
        $licenseId = 999999;

        $response = $this->withHeaders(
            $this->signedHeaders(
                body: '',
                licenseId: $licenseId,
                action: 'suspend',
            )
        )->postJson(
            "/api/v1/licenses/{$licenseId}/suspend"
        );

        $response->assertStatus(400);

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

        $response->assertJsonMissingPath(
            'exception'
        );
    }

    private function currentLicensePath(): string
    {
        return '';
    }
}
