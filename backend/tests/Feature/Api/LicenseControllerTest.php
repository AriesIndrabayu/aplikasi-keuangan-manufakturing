<?php

namespace Tests\Feature\Api;

use App\Models\DeveloperCredential;
use App\Models\LicenseKey;
use App\Services\License\LicenseGenerateService;
use App\Support\Security\DeveloperBodyHash;
use App\Support\Security\DeveloperCanonicalRequest;
use App\Support\Security\DeveloperNonce;
use App\Support\Security\DeveloperSignature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Mockery;
use Tests\TestCase;

class LicenseControllerTest extends TestCase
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
            'X-Developer-Key' => self::DEVELOPER_KEY,
            'X-Developer-Timestamp' => $timestamp,
            'X-Developer-Nonce' => $nonce,
            'X-Developer-Body-Hash' => $bodyHash,
            'X-Developer-Signature' => $signature,
        ];
    }

    public function test_store_returns_generated_license(): void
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
            'data.company_name',
            'PT AJP Test'
        );

        $response->assertJsonPath(
            'data.type_signature',
            'production'
        );

        $response->assertJsonPath(
            'data.expired_date',
            '2027-08-30'
        );

        $response->assertJsonPath(
            'data.is_active',
            true
        );

        $response->assertJsonPath(
            'data.is_trial',
            false
        );

        $this->assertDatabaseCount(
            'license_key',
            1
        );
    }

    public function test_store_accepts_binding_information(): void
    {
        $body = json_encode([
            'company_name' => 'PT AJP Bound',
            'type_signature' => 'production',
            'expired_date' => '2027-08-30',
            'is_trial' => false,
            'bind_domain' => 'example.com',
            'bind_ip' => '192.168.1.100',
        ], JSON_THROW_ON_ERROR);

        $response = $this->withHeaders(
            $this->signedHeaders($body)
        )->postJson(
            '/api/v1/licenses',
            json_decode($body, true, 512, JSON_THROW_ON_ERROR)
        );

        $response->assertCreated();

        $response->assertJsonPath(
            'data.bind_domain',
            'example.com'
        );

        $response->assertJsonPath(
            'data.bind_ip',
            '192.168.1.100'
        );
    }

    public function test_store_does_not_expose_ecrt(): void
    {
        $body = json_encode([
            'company_name' => 'PT AJP Security',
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

        $response->assertJsonMissingPath(
            'data.ecrt'
        );
    }

    public function test_store_uses_license_generate_service(): void
    {
        $license = new LicenseKey([
            'key' => 'AJP-TESTKEY',
            'expired_date' => '2027-08-30',
            'type_signature' => 'production',
            'company_name' => 'PT AJP Mock',
            'is_active' => true,
            'is_trial' => false,
            'bind_domain' => null,
            'bind_ip' => null,
            'ecrt' => str_repeat('a', 64),
        ]);

        $license->id = 1;

        $mock = Mockery::mock(LicenseGenerateService::class);

        $mock->shouldReceive('generate')
            ->once()
            ->with(
                'PT AJP Mock',
                'production',
                '2027-08-30',
                false,
                null,
                null,
            )
            ->andReturn($license);

        $this->app->instance(
            LicenseGenerateService::class,
            $mock
        );

        $body = json_encode([
            'company_name' => 'PT AJP Mock',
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

        $response->assertJsonPath(
            'data.key',
            'AJP-TESTKEY'
        );
    }

    public function test_store_rejects_missing_company_name(): void
    {
        $body = json_encode([
            'type_signature' => 'production',
            'expired_date' => '2027-08-30',
        ], JSON_THROW_ON_ERROR);

        $response = $this->withHeaders(
            $this->signedHeaders($body)
        )->postJson(
            '/api/v1/licenses',
            json_decode($body, true, 512, JSON_THROW_ON_ERROR)
        );

        $response->assertStatus(422);
    }

    public function test_store_rejects_invalid_type_signature(): void
    {
        $body = json_encode([
            'company_name' => 'PT AJP Invalid',
            'type_signature' => 'invalid_type',
            'expired_date' => '2027-08-30',
        ], JSON_THROW_ON_ERROR);

        $response = $this->withHeaders(
            $this->signedHeaders($body)
        )->postJson(
            '/api/v1/licenses',
            json_decode($body, true, 512, JSON_THROW_ON_ERROR)
        );

        $response->assertStatus(422);
    }

    public function test_store_rejects_invalid_expired_date(): void
    {
        $body = json_encode([
            'company_name' => 'PT AJP Invalid Date',
            'type_signature' => 'production',
            'expired_date' => 'invalid-date',
        ], JSON_THROW_ON_ERROR);

        $response = $this->withHeaders(
            $this->signedHeaders($body)
        )->postJson(
            '/api/v1/licenses',
            json_decode($body, true, 512, JSON_THROW_ON_ERROR)
        );

        $response->assertStatus(422);
    }

    public function test_store_rejects_invalid_is_trial(): void
    {
        $body = json_encode([
            'company_name' => 'PT AJP Test',
            'type_signature' => 'production',
            'expired_date' => '2027-08-30',
            'is_trial' => 'not-a-boolean',
        ], JSON_THROW_ON_ERROR);

        $response = $this->withHeaders(
            $this->signedHeaders($body)
        )->postJson(
            '/api/v1/licenses',
            json_decode($body, true, 512, JSON_THROW_ON_ERROR)
        );

        $response->assertStatus(422);
    }

    public function test_store_rejects_oversized_bind_domain(): void
    {
        $body = json_encode([
            'company_name' => 'PT AJP Test',
            'type_signature' => 'production',
            'expired_date' => '2027-08-30',
            'bind_domain' => str_repeat('a', 256),
        ], JSON_THROW_ON_ERROR);

        $response = $this->withHeaders(
            $this->signedHeaders($body)
        )->postJson(
            '/api/v1/licenses',
            json_decode($body, true, 512, JSON_THROW_ON_ERROR)
        );

        $response->assertStatus(422);
    }

    public function test_store_rejects_oversized_bind_ip(): void
    {
        $body = json_encode([
            'company_name' => 'PT AJP Test',
            'type_signature' => 'production',
            'expired_date' => '2027-08-30',
            'bind_ip' => str_repeat('1', 51),
        ], JSON_THROW_ON_ERROR);

        $response = $this->withHeaders(
            $this->signedHeaders($body)
        )->postJson(
            '/api/v1/licenses',
            json_decode($body, true, 512, JSON_THROW_ON_ERROR)
        );

        $response->assertStatus(422);
    }

    public function test_validation_error_follows_api_contract(): void
    {
        $body = json_encode([
            'company_name' => '',
            'type_signature' => 'production',
            'expired_date' => '2027-08-30',
        ], JSON_THROW_ON_ERROR);

        $response = $this->withHeaders(
            $this->signedHeaders($body)
        )->postJson(
            '/api/v1/licenses',
            json_decode($body, true, 512, JSON_THROW_ON_ERROR)
        );

        $response->assertStatus(422);

        /*
        |--------------------------------------------------------------------------
        | Error Contract
        |--------------------------------------------------------------------------
        */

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

        $response->assertJsonPath(
            'error.code',
            'VALIDATION_ERROR'
        );

        $response->assertJsonPath(
            'error.message',
            fn ($value) => is_string($value) && $value !== ''
        );

        $response->assertJsonPath(
            'error.details.company_name',
            fn ($value) => is_array($value) && $value !== []
        );

        /*
        |--------------------------------------------------------------------------
        | Security Contract
        |--------------------------------------------------------------------------
        |
        | Validation error must not expose license integrity secret.
        |
        */

        $response->assertJsonMissingPath(
            'data.ecrt'
        );

        $response->assertJsonMissingPath(
            'error.ecrt'
        );

        $response->assertJsonMissingPath(
            'exception'
        );

        $response->assertJsonMissingPath(
            'trace'
        );
    }
}
