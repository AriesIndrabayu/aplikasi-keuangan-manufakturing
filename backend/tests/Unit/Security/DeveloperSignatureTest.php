<?php

namespace Tests\Unit\Security;

use App\Support\Security\DeveloperSignature;
use InvalidArgumentException;
use Tests\TestCase;

class DeveloperSignatureTest extends TestCase
{
    private const CANONICAL_REQUEST = "POST\n/api/v1/tenant/production\n1788070742\n6fd938d7ab7d1501b29b5d25aedeced3494a4d0ce77059f0d6647dd773824926\n6fd977db9b2afe87a9ceee48432881299a6aaf83d935fbbe83007660287f9c2e";

    private const DEVELOPER_SECRET = 'developer-secret';

    public function test_generates_64_character_hexadecimal_signature(): void
    {
        $signature = DeveloperSignature::generate(
            self::CANONICAL_REQUEST,
            self::DEVELOPER_SECRET,
        );

        $this->assertSame(64, strlen($signature));
        $this->assertMatchesRegularExpression(
            '/^[a-f0-9]{64}$/',
            $signature,
        );
    }

    public function test_generate_is_deterministic(): void
    {
        $first = DeveloperSignature::generate(
            self::CANONICAL_REQUEST,
            self::DEVELOPER_SECRET,
        );

        $second = DeveloperSignature::generate(
            self::CANONICAL_REQUEST,
            self::DEVELOPER_SECRET,
        );

        $this->assertSame($first, $second);
    }

    public function test_signature_can_be_verified(): void
    {
        $signature = DeveloperSignature::generate(
            self::CANONICAL_REQUEST,
            self::DEVELOPER_SECRET,
        );

        $this->assertTrue(
            DeveloperSignature::verify(
                self::CANONICAL_REQUEST,
                self::DEVELOPER_SECRET,
                $signature,
            )
        );
    }

    public function test_uppercase_signature_can_be_verified(): void
    {
        $signature = DeveloperSignature::generate(
            self::CANONICAL_REQUEST,
            self::DEVELOPER_SECRET,
        );

        $this->assertTrue(
            DeveloperSignature::verify(
                self::CANONICAL_REQUEST,
                self::DEVELOPER_SECRET,
                strtoupper($signature),
            )
        );
    }

    public function test_modified_canonical_request_is_rejected(): void
    {
        $signature = DeveloperSignature::generate(
            self::CANONICAL_REQUEST,
            self::DEVELOPER_SECRET,
        );

        $modified = self::CANONICAL_REQUEST."\n";

        $this->assertFalse(
            DeveloperSignature::verify(
                $modified,
                self::DEVELOPER_SECRET,
                $signature,
            )
        );
    }

    public function test_modified_signature_is_rejected(): void
    {
        $signature = DeveloperSignature::generate(
            self::CANONICAL_REQUEST,
            self::DEVELOPER_SECRET,
        );

        $modified = substr($signature, 0, -1).'0';

        $this->assertFalse(
            DeveloperSignature::verify(
                self::CANONICAL_REQUEST,
                self::DEVELOPER_SECRET,
                $modified,
            )
        );
    }

    public function test_wrong_secret_produces_different_signature(): void
    {
        $signature = DeveloperSignature::generate(
            self::CANONICAL_REQUEST,
            self::DEVELOPER_SECRET,
        );

        $different = DeveloperSignature::generate(
            self::CANONICAL_REQUEST,
            'different-secret',
        );

        $this->assertNotSame($signature, $different);
    }

    public function test_invalid_signature_format_is_rejected(): void
    {
        $this->assertFalse(
            DeveloperSignature::isValid('invalid-signature')
        );
    }

    public function test_short_signature_is_rejected(): void
    {
        $this->assertFalse(
            DeveloperSignature::isValid(
                str_repeat('a', 63)
            )
        );
    }

    public function test_empty_signature_is_rejected(): void
    {
        $this->assertFalse(
            DeveloperSignature::isValid('')
        );
    }

    public function test_empty_canonical_request_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DeveloperSignature::generate(
            '',
            self::DEVELOPER_SECRET,
        );
    }

    public function test_signature_changes_when_body_hash_changes(): void
    {
        $modified = str_replace(
            '6fd977db9b2afe87a9ceee48432881299a6aaf83d935fbbe83007660287f9c2e',
            '7fd977db9b2afe87a9ceee48432881299a6aaf83d935fbbe83007660287f9c2e',
            self::CANONICAL_REQUEST,
        );

        $first = DeveloperSignature::generate(
            self::CANONICAL_REQUEST,
            self::DEVELOPER_SECRET,
        );

        $second = DeveloperSignature::generate(
            $modified,
            self::DEVELOPER_SECRET,
        );

        $this->assertNotSame($first, $second);
    }

    public function test_signature_changes_when_nonce_changes(): void
    {
        $modified = str_replace(
            '6fd938d7ab7d1501b29b5d25aedeced3494a4d0ce77059f0d6647dd773824926',
            '7fd938d7ab7d1501b29b5d25aedeced3494a4d0ce77059f0d6647dd773824926',
            self::CANONICAL_REQUEST,
        );

        $first = DeveloperSignature::generate(
            self::CANONICAL_REQUEST,
            self::DEVELOPER_SECRET,
        );

        $second = DeveloperSignature::generate(
            $modified,
            self::DEVELOPER_SECRET,
        );

        $this->assertNotSame($first, $second);
    }

    public function test_verification_rejects_signature_with_wrong_secret(): void
    {
        $signature = DeveloperSignature::generate(
            self::CANONICAL_REQUEST,
            self::DEVELOPER_SECRET,
        );

        $this->assertFalse(
            DeveloperSignature::verify(
                self::CANONICAL_REQUEST,
                'wrong-secret',
                $signature,
            )
        );
    }

    public function test_verification_rejects_invalid_signature_format(): void
    {
        $this->assertFalse(
            DeveloperSignature::verify(
                self::CANONICAL_REQUEST,
                self::DEVELOPER_SECRET,
                'not-a-valid-signature',
            )
        );
    }

    public function test_verification_rejects_empty_secret(): void
    {
        $signature = DeveloperSignature::generate(
            self::CANONICAL_REQUEST,
            self::DEVELOPER_SECRET,
        );

        $this->assertFalse(
            DeveloperSignature::verify(
                self::CANONICAL_REQUEST,
                '',
                $signature,
            )
        );
    }

    public function test_verification_rejects_empty_canonical_request(): void
    {
        $signature = DeveloperSignature::generate(
            self::CANONICAL_REQUEST,
            self::DEVELOPER_SECRET,
        );

        $this->assertFalse(
            DeveloperSignature::verify(
                '',
                self::DEVELOPER_SECRET,
                $signature,
            )
        );
    }

    public function test_verification_rejects_modified_method(): void
    {
        $signature = DeveloperSignature::generate(
            self::CANONICAL_REQUEST,
            self::DEVELOPER_SECRET,
        );

        $modified = str_replace(
            "POST\n",
            "GET\n",
            self::CANONICAL_REQUEST,
        );

        $this->assertFalse(
            DeveloperSignature::verify(
                $modified,
                self::DEVELOPER_SECRET,
                $signature,
            )
        );
    }

    public function test_verification_rejects_modified_path(): void
    {
        $signature = DeveloperSignature::generate(
            self::CANONICAL_REQUEST,
            self::DEVELOPER_SECRET,
        );

        $modified = str_replace(
            '/api/v1/tenant/production',
            '/api/v1/tenant/quality',
            self::CANONICAL_REQUEST,
        );

        $this->assertFalse(
            DeveloperSignature::verify(
                $modified,
                self::DEVELOPER_SECRET,
                $signature,
            )
        );
    }
}
