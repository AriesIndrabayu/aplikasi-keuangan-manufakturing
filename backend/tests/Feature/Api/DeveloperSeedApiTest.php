<?php

namespace Tests\Feature\Api;

use App\Models\DeveloperCredential;
use App\Support\Security\DeveloperBodyHash;
use App\Support\Security\DeveloperCanonicalRequest;
use App\Support\Security\DeveloperNonce;
use App\Support\Security\DeveloperSignature;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DeveloperSeedApiTest extends TestCase
{
    use RefreshDatabase;

    private const DEVELOPER_KEY = 'AJP-DEVELOPER-01';

    private function createDeveloperCredential(): DeveloperCredential
    {
        $developerSecret = config('developer.bootstrap_secret');

        return DeveloperCredential::create([
            'developer_key' => self::DEVELOPER_KEY,
            'name' => 'AJP Developer',
            'password' => Hash::make('Developer@12345'),
            'developer_secret' => $developerSecret,
            'is_active' => true,
        ]);
    }

    private function signedHeaders(
        string $body = '{}',
        ?string $timestamp = null,
        ?string $nonce = null,
        string $path = '/api/v1/devel/seed',
    ): array {
        $timestamp ??= (string) CarbonImmutable::now()->timestamp;
        $nonce ??= DeveloperNonce::generate();

        $bodyHash = DeveloperBodyHash::calculate(
            $body
        );

        $canonicalRequest = DeveloperCanonicalRequest::build(
            method: 'POST',
            path: $path,
            timestamp: $timestamp,
            nonce: $nonce,
            bodyHash: $bodyHash,
        );

        $developerSecret = config('developer.bootstrap_secret');

        $this->assertIsString($developerSecret);
        $this->assertSame(64, strlen($developerSecret));

        $signature = DeveloperSignature::generate(
            $canonicalRequest,
            $developerSecret
        );

        return [
            'X-Developer-Key' => self::DEVELOPER_KEY,
            'X-Developer-Timestamp' => $timestamp,
            'X-Developer-Nonce' => $nonce,
            'X-Developer-Body-Hash' => $bodyHash,
            'X-Developer-Signature' => $signature,
        ];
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
        string $path = '/api/v1/devel/seed',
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

    public function test_valid_signed_seed_request_is_accepted(): void
    {
        $this->createDeveloperCredential();

        $body = '{}';

        $headers = $this->signedHeaders($body);

        $response = $this->postRawJson(
            $body,
            $headers
        );

        $response->assertSuccessful();

        $response->assertJsonPath(
            'data.seeded',
            true
        );

        $response->assertJsonPath(
            'data.message',
            'Developer seed API executed successfully.'
        );

    }

    public function test_missing_developer_key_is_rejected(): void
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

        $response->assertJsonPath(
            'error.message',
            'Permintaan tidak dapat diproses.'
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

        $response->assertStatus(400);

        $response->assertJsonPath(
            'error.code',
            'BAD_REQUEST'
        );

        $response->assertJsonPath(
            'error.message',
            'Permintaan tidak dapat diproses.'
        );
    }

    public function test_expired_timestamp_is_rejected(): void
    {
        $timestamp = (string) CarbonImmutable::now()
            ->subSeconds(301)
            ->timestamp;

        $body = '{}';

        $headers = $this->signedHeaders(
            $body,
            $timestamp
        );

        $response = $this->postRawJson(
            $body,
            $headers
        );

        $response->assertStatus(400);

        $response->assertJsonPath(
            'error.code',
            'BAD_REQUEST'
        );

        $response->assertJsonPath(
            'error.message',
            'Permintaan tidak dapat diproses.'
        );
    }

    public function test_replayed_nonce_is_rejected(): void
    {
        $this->createDeveloperCredential();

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
        $signedBody = '{}';

        $headers = $this->signedHeaders(
            $signedBody
        );

        $modifiedBody = '{"modified":true}';

        $response = $this->postRawJson(
            $modifiedBody,
            $headers
        );

        $response->assertStatus(400);

        $response->assertJsonPath(
            'error.code',
            'BAD_REQUEST'
        );

        $response->assertJsonPath(
            'error.message',
            'Permintaan tidak dapat diproses.'
        );
    }

    public function test_modified_request_path_is_rejected(): void
    {
        $body = '{}';

        $headers = $this->signedHeaders(
            $body,
            null,
            null,
            '/api/v1/bootstrap'
        );

        $response = $this->postRawJson(
            $body,
            $headers,
            '/api/v1/devel/seed'
        );

        $response->assertStatus(400);

        $response->assertJsonPath(
            'error.code',
            'BAD_REQUEST'
        );

        $response->assertJsonPath(
            'error.message',
            'Permintaan tidak dapat diproses.'
        );
    }
}
