<?php

namespace Tests\Unit\Security;

use App\Support\Security\DeveloperBodyHash;
use App\Support\Security\DeveloperCanonicalRequest;
use App\Support\Security\DeveloperNonce;
use InvalidArgumentException;
use Tests\TestCase;

class DeveloperCanonicalRequestTest extends TestCase
{
    private string $timestamp = '1756256400';

    private string $nonce;

    private string $bodyHash;

    protected function setUp(): void
    {
        parent::setUp();

        $this->nonce = DeveloperNonce::generate();

        $this->bodyHash = DeveloperBodyHash::calculate(
            '{"name":"test"}'
        );
    }

    public function test_builds_canonical_request_in_fixed_order(): void
    {
        $result = DeveloperCanonicalRequest::build(
            'POST',
            '/api/v1/developer/bootstrap',
            $this->timestamp,
            $this->nonce,
            $this->bodyHash,
        );

        $expected = implode("\n", [
            'POST',
            '/api/v1/developer/bootstrap',
            $this->timestamp,
            $this->nonce,
            $this->bodyHash,
        ]);

        $this->assertSame($expected, $result);
    }

    public function test_method_is_normalized_to_uppercase(): void
    {
        $result = DeveloperCanonicalRequest::build(
            'post',
            '/api/v1/developer/bootstrap',
            $this->timestamp,
            $this->nonce,
            $this->bodyHash,
        );

        $this->assertStringStartsWith(
            "POST\n",
            $result
        );
    }

    public function test_trailing_whitespace_is_removed_from_components(): void
    {
        $result = DeveloperCanonicalRequest::build(
            ' POST ',
            ' /api/v1/developer/bootstrap ',
            " {$this->timestamp} ",
            " {$this->nonce} ",
            " {$this->bodyHash} ",
        );

        $expected = implode("\n", [
            'POST',
            '/api/v1/developer/bootstrap',
            $this->timestamp,
            $this->nonce,
            $this->bodyHash,
        ]);

        $this->assertSame($expected, $result);
    }

    public function test_canonical_request_has_no_trailing_newline(): void
    {
        $result = DeveloperCanonicalRequest::build(
            'POST',
            '/api/v1/developer/bootstrap',
            $this->timestamp,
            $this->nonce,
            $this->bodyHash,
        );

        $this->assertFalse(
            str_ends_with($result, "\n")
        );
    }

    public function test_canonical_request_uses_exactly_five_components(): void
    {
        $result = DeveloperCanonicalRequest::build(
            'POST',
            '/api/v1/developer/bootstrap',
            $this->timestamp,
            $this->nonce,
            $this->bodyHash,
        );

        $this->assertCount(
            5,
            explode("\n", $result)
        );
    }

    public function test_same_input_produces_identical_canonical_request(): void
    {
        $first = DeveloperCanonicalRequest::build(
            'POST',
            '/api/v1/developer/bootstrap',
            $this->timestamp,
            $this->nonce,
            $this->bodyHash,
        );

        $second = DeveloperCanonicalRequest::build(
            'POST',
            '/api/v1/developer/bootstrap',
            $this->timestamp,
            $this->nonce,
            $this->bodyHash,
        );

        $this->assertSame($first, $second);
    }

    public function test_different_method_changes_canonical_request(): void
    {
        $post = DeveloperCanonicalRequest::build(
            'POST',
            '/api/v1/developer/bootstrap',
            $this->timestamp,
            $this->nonce,
            $this->bodyHash,
        );

        $put = DeveloperCanonicalRequest::build(
            'PUT',
            '/api/v1/developer/bootstrap',
            $this->timestamp,
            $this->nonce,
            $this->bodyHash,
        );

        $this->assertNotSame($post, $put);
    }

    public function test_different_path_changes_canonical_request(): void
    {
        $first = DeveloperCanonicalRequest::build(
            'POST',
            '/api/v1/developer/bootstrap',
            $this->timestamp,
            $this->nonce,
            $this->bodyHash,
        );

        $second = DeveloperCanonicalRequest::build(
            'POST',
            '/api/v1/developer/login',
            $this->timestamp,
            $this->nonce,
            $this->bodyHash,
        );

        $this->assertNotSame($first, $second);
    }

    public function test_invalid_path_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DeveloperCanonicalRequest::build(
            'POST',
            'api/v1/developer/bootstrap',
            $this->timestamp,
            $this->nonce,
            $this->bodyHash,
        );
    }

    public function test_invalid_timestamp_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DeveloperCanonicalRequest::build(
            'POST',
            '/api/v1/developer/bootstrap',
            'invalid',
            $this->nonce,
            $this->bodyHash,
        );
    }

    public function test_invalid_nonce_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DeveloperCanonicalRequest::build(
            'POST',
            '/api/v1/developer/bootstrap',
            $this->timestamp,
            'invalid-nonce',
            $this->bodyHash,
        );
    }

    public function test_invalid_body_hash_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DeveloperCanonicalRequest::build(
            'POST',
            '/api/v1/developer/bootstrap',
            $this->timestamp,
            $this->nonce,
            'invalid-body-hash',
        );
    }

    public function test_body_hash_is_normalized_to_lowercase(): void
    {
        $result = DeveloperCanonicalRequest::build(
            'POST',
            '/api/v1/developer/bootstrap',
            $this->timestamp,
            $this->nonce,
            strtoupper($this->bodyHash),
        );

        $this->assertSame(
            $this->bodyHash,
            explode("\n", $result)[4]
        );
    }
}
