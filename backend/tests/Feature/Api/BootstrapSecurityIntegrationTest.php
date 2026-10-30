<?php

namespace Tests\Feature\Api;

use App\Models\DeveloperCredential;
use App\Support\Security\DeveloperBodyHash;
// use App\Support\Security\DeveloperCredential;
use App\Support\Security\DeveloperCanonicalRequest;
use App\Support\Security\DeveloperNonce;
use App\Support\Security\DeveloperSignature;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class BootstrapSecurityIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private const DEVELOPER_KEY = 'AJP-DEVELOPER-01';

    private const SECRET =
        '0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';

    protected function setUp(): void
    {
        parent::setUp();

        Config::set(
            'developer.key',
            self::DEVELOPER_KEY
        );

        Config::set(
            'developer.bootstrap_secret',
            self::SECRET
        );

        Config::set(
            'developer.signature_ttl',
            300
        );

        Config::set(
            'developer.clock_skew',
            30
        );

        DeveloperCredential::create([
            'developer_key' => self::DEVELOPER_KEY,
            'name' => 'Test Developer',
            'password' => Hash::make('test-password'),
            'developer_secret' => self::SECRET,
            'is_active' => true,
        ]);

        Cache::flush();
    }

    private function signedHeaders(
        string $body = '{}',
        ?string $timestamp = null,
        ?string $nonce = null,
        string $path = '/api/v1/bootstrap',
    ): array {
        $timestamp ??= (string) CarbonImmutable::now()->timestamp;
        $nonce ??= DeveloperNonce::generate();

        $bodyHash = DeveloperBodyHash::calculate($body);

        $canonicalRequest = DeveloperCanonicalRequest::build(
            method: 'POST',
            path: $path,
            timestamp: $timestamp,
            nonce: $nonce,
            bodyHash: $bodyHash,
        );

        $signature = DeveloperSignature::generate(
            $canonicalRequest,
            self::SECRET
        );

        return [
            // 'X-Developer-Key' => DeveloperCredential::key(),
            'X-Developer-Key' => self::DEVELOPER_KEY,
            'X-Developer-Timestamp' => $timestamp,
            'X-Developer-Nonce' => $nonce,
            'X-Developer-Body-Hash' => $bodyHash,
            'X-Developer-Signature' => $signature,
        ];
    }

    public function test_valid_signed_bootstrap_request_is_accepted(): void
    {
        $body = '{}';

        $response = $this->postRawJson(
            $body,
            $this->signedHeaders($body)
        );

        $response->assertSuccessful();

        $response->assertJsonPath(
            'data.security_verified',
            true
        );

        $response->assertJsonPath(
            'data.message',
            'Developer bootstrap security verified.'
        );
    }

    public function test_missing_developer_key_is_rejected(): void
    {
        $body = '{}';

        $headers = $this->signedHeaders($body);

        unset($headers['X-Developer-Key']);

        $response = $this->withHeaders(
            $headers
        )->post(
            '/api/v1/bootstrap',
            [],
            [
                'CONTENT_TYPE' => 'application/json',
            ]
        );

        $this->assertBadRequestErrorContract(
            $response
        );
    }

    public function test_invalid_signature_is_rejected(): void
    {
        $body = '{}';

        $headers = $this->signedHeaders($body);

        $headers['X-Developer-Signature'] =
            str_repeat('a', 64);

        $response = $this->postRawJson(
            $body,
            $headers
        );

        $this->assertBadRequestErrorContract(
            $response
        );
    }

    public function test_expired_timestamp_is_rejected(): void
    {
        $body = '{}';

        $timestamp = (string) CarbonImmutable::now()
            ->subSeconds(301)
            ->timestamp;

        $headers = $this->signedHeaders(
            $body,
            $timestamp
        );

        $response = $this->postRawJson(
            $body,
            $headers
        );

        $this->assertBadRequestErrorContract(
            $response
        );
    }

    public function test_replayed_nonce_is_rejected(): void
    {
        $body = '{}';

        $headers = $this->signedHeaders($body);

        $firstResponse = $this->postRawJson(
            $body,
            $headers
        );

        $firstResponse->assertSuccessful();

        $secondResponse = $this->postRawJson(
            $body,
            $headers
        );

        $secondResponse->assertStatus(400);

        $secondResponse->assertJsonPath(
            'error.code',
            'BAD_REQUEST'
        );

        $secondResponse->assertJsonPath(
            'error.message',
            'Permintaan tidak dapat diproses.'
        );
    }

    public function test_modified_body_is_rejected(): void
    {
        $originalBody = '{}';
        $modifiedBody = '{"modified":true}';

        $headers = $this->signedHeaders(
            $originalBody
        );

        $response = $this->postRawJson(
            $modifiedBody,
            $headers
        );

        $this->assertBadRequestErrorContract(
            $response
        );
    }

    public function test_modified_request_path_is_rejected(): void
    {
        $body = '{}';

        /*
         * Signature dibuat untuk path yang berbeda
         * dari path request aktual.
         */
        $headers = $this->signedHeaders(
            $body,
            null,
            null,
            '/api/v1/bootstrap/modified'
        );

        /*
         * Request aktual tetap dikirim ke endpoint
         * yang valid agar middleware dijalankan.
         */
        $response = $this->postRawJson(
            $body,
            $headers,
            '/api/v1/bootstrap'
        );

        $this->assertBadRequestErrorContract(
            $response
        );
    }

    /**
     * Convert X-* headers into Symfony server header names
     * for raw HTTP body testing.
     */
    private function normalizeServerHeaders(
        array $headers
    ): array {
        $server = [];

        foreach ($headers as $name => $value) {
            $server[
                'HTTP_'.strtoupper(
                    str_replace(
                        '-',
                        '_',
                        $name
                    )
                )
            ] = $value;
        }

        return $server;
    }

    private function postRawJson(
        string $body,
        array $headers,
        string $path = '/api/v1/bootstrap',
    ) {
        return $this->call(
            'POST',
            $path,
            [],
            [],
            [],
            array_merge(
                [
                    'CONTENT_TYPE' => 'application/json',
                ],
                $this->normalizeServerHeaders($headers)
            ),
            $body
        );
    }

    private function assertBadRequestErrorContract(
        TestResponse $response
    ): void {
        $response->assertStatus(400);

        $response->assertJsonPath(
            'error.code',
            'BAD_REQUEST'
        );

        $response->assertJsonPath(
            'error.message',
            'Permintaan tidak dapat diproses.'
        );

        $response->assertJsonPath(
            'meta.api_version',
            'v1'
        );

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
    }
}
