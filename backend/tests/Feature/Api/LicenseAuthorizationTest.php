<?php

namespace Tests\Feature\Api;

use App\Models\DeveloperCredential;
use App\Models\LicenseKey;
use App\Services\License\LicenseIntegrityService;
use App\Support\Security\DeveloperBodyHash;
use App\Support\Security\DeveloperCanonicalRequest;
use App\Support\Security\DeveloperNonce;
use App\Support\Security\DeveloperSignature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LicenseAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private LicenseKey $license;

    private const DEVELOPER_KEY = 'AJP-DEVELOPER-01';

    private const DEVELOPER_SECRET =
        '0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';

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

        config([
            'developer.key' => self::DEVELOPER_KEY,
            'developer.bootstrap_secret' => self::DEVELOPER_SECRET,
            'developer.signature_ttl' => 300,
            'developer.clock_skew' => 30,
        ]);

        DeveloperCredential::create([
            'developer_key' => self::DEVELOPER_KEY,
            'name' => 'AJP Developer',
            'password' => Hash::make('Developer@12345'),
            'developer_secret' => self::DEVELOPER_SECRET,
            'is_active' => true,
        ]);
    }

    /**
     * Create headers for a valid signed B2B request.
     */
    private function signedHeaders(
        string $body = '{}',
        ?string $timestamp = null,
        ?string $nonce = null,
    ): array {
        $timestamp ??= (string) now()->timestamp;
        $nonce ??= DeveloperNonce::generate();

        $bodyHash = DeveloperBodyHash::calculate($body);

        $canonicalRequest = DeveloperCanonicalRequest::build(
            method: 'POST',
            path: '/api/v1/licenses',
            timestamp: $timestamp,
            nonce: $nonce,
            bodyHash: $bodyHash,
        );

        $signature = DeveloperSignature::generate(
            $canonicalRequest,
            self::DEVELOPER_SECRET,
        );

        return [
            'X-License-Key' => $this->license->key,
            'X-Developer-Key' => self::DEVELOPER_KEY,
            'X-Developer-Timestamp' => $timestamp,
            'X-Developer-Nonce' => $nonce,
            'X-Developer-Body-Hash' => $bodyHash,
            'X-Developer-Signature' => $signature,
        ];
    }

    public function test_valid_b2b_request_is_allowed(): void
    {
        $body = json_encode([
            'company_name' => 'PT AJP Test',
            'type_signature' => 'production',
            'expired_date' => '2027-08-30',
        ], JSON_THROW_ON_ERROR);

        $response = $this->withHeaders(
            $this->signedHeaders($body)
        )->postJson(
            '/api/v1/licenses',
            json_decode($body, true, 512, JSON_THROW_ON_ERROR)
        );

        $response->assertCreated();
    }

    public function test_missing_developer_key_is_rejected(): void
    {
        $body = json_encode([
            'company_name' => 'PT AJP Test',
            'type_signature' => 'production',
            'expired_date' => '2027-08-30',
        ], JSON_THROW_ON_ERROR);

        $headers = $this->signedHeaders($body);

        unset($headers['X-Developer-Key']);

        $response = $this->withHeaders($headers)->postJson(
            '/api/v1/licenses',
            json_decode($body, true, 512, JSON_THROW_ON_ERROR)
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

        $response->assertJsonPath(
            'error.code',
            'BAD_REQUEST'
        );

        $response->assertJsonPath(
            'error.message',
            fn ($value) => is_string($value) && $value !== ''
        );
    }

    public function test_invalid_signature_is_rejected(): void
    {
        $body = json_encode([
            'company_name' => 'PT AJP Test',
            'type_signature' => 'production',
            'expired_date' => '2027-08-30',
        ], JSON_THROW_ON_ERROR);

        $headers = $this->signedHeaders($body);

        $headers['X-Developer-Signature'] = str_repeat('a', 64);

        $response = $this->withHeaders($headers)->postJson(
            '/api/v1/licenses',
            json_decode($body, true, 512, JSON_THROW_ON_ERROR)
        );

        $response->assertStatus(400);
    }

    public function test_replayed_nonce_is_rejected(): void
    {
        $body = json_encode([
            'company_name' => 'PT AJP Test',
            'type_signature' => 'production',
            'expired_date' => '2027-08-30',
        ], JSON_THROW_ON_ERROR);

        $headers = $this->signedHeaders($body);

        $payload = json_decode(
            $body,
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $firstResponse = $this->withHeaders($headers)->postJson(
            '/api/v1/licenses',
            $payload
        );

        $firstResponse->assertCreated();

        $secondResponse = $this->withHeaders($headers)->postJson(
            '/api/v1/licenses',
            $payload
        );

        $secondResponse->assertStatus(400);
    }

    public function test_inactive_developer_is_rejected(): void
    {
        DeveloperCredential::query()
            ->where('developer_key', self::DEVELOPER_KEY)
            ->update([
                'is_active' => false,
            ]);

        $body = json_encode([
            'company_name' => 'PT AJP Test',
            'type_signature' => 'production',
            'expired_date' => '2027-08-30',
        ], JSON_THROW_ON_ERROR);

        $headers = $this->signedHeaders($body);

        $response = $this->withHeaders($headers)->postJson(
            '/api/v1/licenses',
            json_decode($body, true, 512, JSON_THROW_ON_ERROR)
        );

        $response->assertStatus(400);
    }
}
