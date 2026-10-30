<?php

namespace Tests\Unit\Security;

use App\Models\DeveloperCredential;
use App\Support\Security\DeveloperBodyHash;
use App\Support\Security\DeveloperCanonicalRequest;
// use App\Support\Security\DeveloperCredential;
use App\Support\Security\DeveloperNonce;
use App\Support\Security\DeveloperSignature;
use App\Support\Security\DeveloperSignatureVerifier;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;
use Tests\TestCase;

class DeveloperSignatureVerifierTest extends TestCase
{
    use RefreshDatabase;

    private DeveloperSignatureVerifier $verifier;

    private const DEVELOPER_KEY = 'AJP-DEVELOPER-01';

    private const SECRET =
        '0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';

    protected function setUp(): void
    {
        parent::setUp();

        $this->verifier = new DeveloperSignatureVerifier;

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

    private function makeSignedRequest(
        string $body = '{}',
        ?string $timestamp = null,
        ?string $nonce = null,
        string $path = '/api/v1/bootstrap',
    ): Request {
        $timestamp ??= (string) now()->timestamp;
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

        $request = Request::create(
            $path,
            'POST',
            [],
            [],
            [],
            [],
            $body,
        );

        $request->headers->add([
            'X-Developer-Key' => self::DEVELOPER_KEY,
            'X-Developer-Timestamp' => $timestamp,
            'X-Developer-Nonce' => $nonce,
            'X-Developer-Body-Hash' => $bodyHash,
            'X-Developer-Signature' => $signature,
        ]);

        return $request;
    }

    public function test_valid_developer_request_is_accepted(): void
    {
        $request = $this->makeSignedRequest();

        $this->verifier->verify($request);

        $this->assertTrue(true);
    }

    public function test_replayed_request_is_rejected(): void
    {
        $request = $this->makeSignedRequest();

        $this->verifier->verify($request);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Developer request nonce has already been used.'
        );

        $this->verifier->verify($request);
    }

    public function test_invalid_developer_key_is_rejected(): void
    {
        $request = $this->makeSignedRequest();

        $request->headers->set(
            'X-Developer-Key',
            'INVALID-DEVELOPER-KEY'
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Developer key is invalid.'
        );

        $this->verifier->verify($request);
    }

    public function test_missing_developer_key_is_rejected(): void
    {
        $request = $this->makeSignedRequest();

        $request->headers->remove(
            'X-Developer-Key'
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Developer key is required.'
        );

        $this->verifier->verify($request);
    }

    public function test_expired_timestamp_is_rejected(): void
    {
        $timestamp = (string) CarbonImmutable::now()
            ->subSeconds(
                (int) config('developer.signature_ttl') + 1
            )
            ->timestamp;

        $request = $this->makeSignedRequest(
            timestamp: $timestamp
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Developer request timestamp has expired.'
        );

        $this->verifier->verify($request);
    }

    public function test_future_timestamp_is_rejected(): void
    {
        $timestamp = (string) CarbonImmutable::now()
            ->addSeconds(
                (int) config('developer.clock_skew') + 1
            )
            ->timestamp;

        $request = $this->makeSignedRequest(
            timestamp: $timestamp
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Developer request timestamp is from the future.'
        );

        $this->verifier->verify($request);
    }

    public function test_invalid_nonce_is_rejected(): void
    {
        $request = $this->makeSignedRequest();
        $request->headers->set(
            'X-Developer-Nonce',
            'invalid'
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Developer request nonce is invalid.'
        );

        $this->verifier->verify($request);
    }

    public function test_invalid_body_hash_is_rejected(): void
    {
        $request = $this->makeSignedRequest();

        $request->headers->set(
            'X-Developer-Body-Hash',
            str_repeat('a', 64)
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Developer body hash is invalid.'
        );

        $this->verifier->verify($request);
    }

    public function test_modified_body_is_rejected(): void
    {
        $originalBody = '{"name":"test"}';
        $modifiedBody = '{"name":"modified"}';

        $signedRequest = $this->makeSignedRequest(
            body: $originalBody
        );

        $modifiedRequest = Request::create(
            '/api/v1/bootstrap',
            'POST',
            [],
            [],
            [],
            [],
            $modifiedBody,
        );

        $modifiedRequest->headers->add([
            'X-Developer-Key' => $signedRequest->header(
                'X-Developer-Key'
            ),
            'X-Developer-Timestamp' => $signedRequest->header(
                'X-Developer-Timestamp'
            ),
            'X-Developer-Nonce' => $signedRequest->header(
                'X-Developer-Nonce'
            ),
            'X-Developer-Body-Hash' => $signedRequest->header(
                'X-Developer-Body-Hash'
            ),
            'X-Developer-Signature' => $signedRequest->header(
                'X-Developer-Signature'
            ),
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Developer body hash is invalid.'
        );

        $this->verifier->verify($modifiedRequest);
    }

    public function test_invalid_signature_is_rejected(): void
    {
        $request = $this->makeSignedRequest();

        $request->headers->set(
            'X-Developer-Signature',
            str_repeat('a', 64)
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Developer signature is invalid.'
        );

        $this->verifier->verify($request);
    }

    public function test_invalid_signature_does_not_consume_nonce(): void
    {
        $request = $this->makeSignedRequest();

        $nonce = $request->header(
            'X-Developer-Nonce'
        );

        $request->headers->set(
            'X-Developer-Signature',
            str_repeat('a', 64)
        );

        try {
            $this->verifier->verify($request);
        } catch (InvalidArgumentException) {
            // Expected.
        }

        $this->assertTrue(
            DeveloperNonce::consume($nonce)
        );
    }

    public function test_modified_request_path_is_rejected(): void
    {
        $signedRequest = $this->makeSignedRequest(
            path: '/api/v1/bootstrap'
        );

        $modifiedRequest = Request::create(
            '/api/v1/modified',
            'POST',
            [],
            [],
            [],
            [],
            $signedRequest->getContent(),
        );

        $modifiedRequest->headers->add([
            'X-Developer-Key' => $signedRequest->header(
                'X-Developer-Key'
            ),
            'X-Developer-Timestamp' => $signedRequest->header(
                'X-Developer-Timestamp'
            ),
            'X-Developer-Nonce' => $signedRequest->header(
                'X-Developer-Nonce'
            ),
            'X-Developer-Body-Hash' => $signedRequest->header(
                'X-Developer-Body-Hash'
            ),
            'X-Developer-Signature' => $signedRequest->header(
                'X-Developer-Signature'
            ),
        ]);

        $this->expectException(
            InvalidArgumentException::class
        );

        $this->expectExceptionMessage(
            'Developer signature is invalid.'
        );

        $this->verifier->verify($modifiedRequest);
    }
}
