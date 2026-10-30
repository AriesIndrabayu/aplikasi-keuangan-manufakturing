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
use Tests\TestCase;

class B2BAuthenticationIntegrationTest extends TestCase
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
        $timestamp ??=
            (string) CarbonImmutable::now()->timestamp;

        $nonce ??=
            DeveloperNonce::generate();

        $bodyHash =
            DeveloperBodyHash::calculate($body);

        $canonicalRequest =
            DeveloperCanonicalRequest::build(
                method: 'POST',
                path: $path,
                timestamp: $timestamp,
                nonce: $nonce,
                bodyHash: $bodyHash,
            );

        // $signature =
        //     DeveloperSignature::generate(
        //         $canonicalRequest,
        //         DeveloperCredential::bootstrapSecret(),
        //     );
        $signature =
                DeveloperSignature::generate(
                    $canonicalRequest,
                    self::SECRET,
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

    public function test_valid_b2b_request_completes_full_security_flow(): void
    {
        $body = '{"source":"b2b","event":"production"}';

        $response = $this->call(
            'POST',
            '/api/v1/bootstrap',
            [],
            [],
            [],
            array_merge(
                [
                    'CONTENT_TYPE' => 'application/json',
                ],
                $this->normalizeServerHeaders(
                    $this->signedHeaders($body)
                )
            ),
            $body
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

    public function test_invalid_signature_is_stopped_before_controller(): void
    {
        $body = '{}';

        $headers =
            $this->signedHeaders($body);

        $headers['X-Developer-Signature'] =
            str_repeat('a', 64);

        $response = $this->call(
            'POST',
            '/api/v1/bootstrap',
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

        $this->assertSecurityErrorContract(
            $response
        );
    }

    public function test_replayed_nonce_is_stopped_before_controller(): void
    {
        $body = '{}';

        $headers =
            $this->signedHeaders($body);

        $firstResponse = $this->call(
            'POST',
            '/api/v1/bootstrap',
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

        $firstResponse->assertSuccessful();

        $secondResponse = $this->call(
            'POST',
            '/api/v1/bootstrap',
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

        $this->assertSecurityErrorContract(
            $secondResponse
        );
    }

    public function test_modified_body_is_stopped_before_controller(): void
    {
        $originalBody =
            '{"amount":100}';

        $modifiedBody =
            '{"amount":999}';

        $headers =
            $this->signedHeaders(
                $originalBody
            );

        $response = $this->call(
            'POST',
            '/api/v1/bootstrap',
            [],
            [],
            [],
            array_merge(
                [
                    'CONTENT_TYPE' => 'application/json',
                ],
                $this->normalizeServerHeaders($headers)
            ),
            $modifiedBody
        );

        $this->assertSecurityErrorContract(
            $response
        );
    }

    public function test_modified_path_invalidates_signature(): void
    {
        $body = '{}';

        /*
         * Signature dibuat untuk path bootstrap.
         */
        $headers =
            $this->signedHeaders(
                body: $body,
                path: '/api/v1/bootstrap'
            );

        /*
         * Request aktual dikirim ke path
         * yang berbeda.
         */
        $response = $this->call(
            'POST',
            '/api/v1/bootstrap/modified',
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

        /*
         * Endpoint tersebut tidak boleh lolos
         * sebagai request B2B valid.
         */
        $this->assertTrue(
            in_array(
                $response->getStatusCode(),
                [400, 404],
                true
            )
        );
    }

    public function test_expired_timestamp_is_stopped_before_controller(): void
    {
        $timestamp =
            (string) CarbonImmutable::now()
                ->subSeconds(301)
                ->timestamp;

        $body = '{}';

        $headers =
            $this->signedHeaders(
                body: $body,
                timestamp: $timestamp
            );

        $response = $this->call(
            'POST',
            '/api/v1/bootstrap',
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

        $this->assertSecurityErrorContract(
            $response
        );
    }

    public function test_missing_developer_key_is_stopped_before_controller(): void
    {
        $body = '{}';

        $headers =
            $this->signedHeaders($body);

        unset(
            $headers['X-Developer-Key']
        );

        $response = $this->call(
            'POST',
            '/api/v1/bootstrap',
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

        $this->assertSecurityErrorContract(
            $response
        );
    }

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

    private function assertSecurityErrorContract(
        $response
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

        $this->assertStringNotContainsString(
            'secret',
            strtolower(
                $response->getContent()
            )
        );

        $this->assertStringNotContainsString(
            'signature',
            strtolower(
                $response->getContent()
            )
        );
    }
}
