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

class DeveloperB2BMiddlewareTest extends TestCase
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

    public function test_valid_b2b_request_passes_middleware(): void
    {
        $body = '{}';

        $headers = $this->signedHeaders($body);

        $response = $this->postRawJson(
            $body,
            $headers
        );

        $response->assertSuccessful();

        $response->assertJsonPath(
            'data.security_verified',
            true
        );
    }

    public function test_missing_developer_key_is_blocked(): void
    {
        $body = '{}';

        $headers = $this->signedHeaders($body);

        unset($headers['X-Developer-Key']);

        $response = $this->postRawJson(
            $body,
            $headers
        );

        $response->assertStatus(400);

        $response->assertJsonPath(
            'error.code',
            'BAD_REQUEST'
        );
    }

    public function test_invalid_signature_is_blocked(): void
    {
        $body = '{}';

        $headers = $this->signedHeaders($body);

        $headers['X-Developer-Signature'] =
            str_repeat('a', 64);

        $response = $this->postRawJson(
            $body,
            $headers
        );

        $response->assertStatus(400);

        $response->assertJsonPath(
            'error.code',
            'BAD_REQUEST'
        );
    }

    public function test_replayed_nonce_is_blocked(): void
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
    }

    private function signedHeaders(
        string $body,
        ?string $timestamp = null,
        ?string $nonce = null,
    ): array {
        $timestamp ??= (string) CarbonImmutable::now()->timestamp;

        $nonce ??= DeveloperNonce::generate();

        $bodyHash = DeveloperBodyHash::calculate(
            $body
        );

        $canonicalRequest =
            DeveloperCanonicalRequest::build(
                method: 'POST',
                path: '/api/v1/bootstrap',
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

    private function postRawJson(
        string $body,
        array $headers
    ) {
        $server = [
            'CONTENT_TYPE' => 'application/json',
        ];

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

        return $this->call(
            'POST',
            '/api/v1/bootstrap',
            [],
            [],
            [],
            $server,
            $body
        );
    }
}
