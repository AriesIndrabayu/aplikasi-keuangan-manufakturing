<?php

namespace Tests\Unit\Security;

use App\Support\Security\DeveloperBodyHash;
use Tests\TestCase;

class DeveloperBodyHashTest extends TestCase
{
    public function test_calculates_sha256_hash(): void
    {
        $body = '{"name":"test"}';

        $hash = DeveloperBodyHash::calculate($body);

        $this->assertSame(
            hash('sha256', $body),
            $hash
        );
    }

    public function test_generated_hash_is_64_character_hexadecimal(): void
    {
        $hash = DeveloperBodyHash::calculate(
            '{"name":"test"}'
        );

        $this->assertSame(64, strlen($hash));
        $this->assertTrue(
            ctype_xdigit($hash)
        );
    }

    public function test_empty_body_has_valid_sha256_hash(): void
    {
        $hash = DeveloperBodyHash::calculate('');

        $this->assertSame(
            hash('sha256', ''),
            $hash
        );

        $this->assertTrue(
            DeveloperBodyHash::isValid($hash)
        );
    }

    public function test_same_body_produces_same_hash(): void
    {
        $body = '{"name":"test","value":123}';

        $first = DeveloperBodyHash::calculate($body);
        $second = DeveloperBodyHash::calculate($body);

        $this->assertSame($first, $second);
    }

    public function test_different_body_produces_different_hash(): void
    {
        $first = DeveloperBodyHash::calculate(
            '{"name":"test"}'
        );

        $second = DeveloperBodyHash::calculate(
            '{"name":"test2"}'
        );

        $this->assertNotSame($first, $second);
    }

    public function test_verify_accepts_matching_hash(): void
    {
        $body = '{"name":"test"}';

        $hash = DeveloperBodyHash::calculate($body);

        $this->assertTrue(
            DeveloperBodyHash::verify($body, $hash)
        );
    }

    public function test_verify_rejects_modified_body(): void
    {
        $originalBody = '{"name":"test"}';
        $modifiedBody = '{"name":"tampered"}';

        $hash = DeveloperBodyHash::calculate($originalBody);

        $this->assertFalse(
            DeveloperBodyHash::verify(
                $modifiedBody,
                $hash
            )
        );
    }

    public function test_verify_rejects_modified_hash(): void
    {
        $body = '{"name":"test"}';

        $hash = DeveloperBodyHash::calculate($body);

        $tamperedHash = str_repeat('0', 64);

        $this->assertFalse(
            DeveloperBodyHash::verify(
                $body,
                $tamperedHash
            )
        );

        $this->assertNotSame($hash, $tamperedHash);
    }

    public function test_verify_rejects_invalid_hash(): void
    {
        $body = '{"name":"test"}';

        $this->assertFalse(
            DeveloperBodyHash::verify(
                $body,
                'invalid-hash'
            )
        );
    }

    public function test_verify_accepts_uppercase_hex_hash(): void
    {
        $body = '{"name":"test"}';

        $hash = strtoupper(
            DeveloperBodyHash::calculate($body)
        );

        $this->assertTrue(
            DeveloperBodyHash::verify($body, $hash)
        );
    }

    public function test_whitespace_in_body_changes_hash(): void
    {
        $body1 = '{"name":"test"}';
        $body2 = '{ "name":"test" }';

        $hash1 = DeveloperBodyHash::calculate($body1);
        $hash2 = DeveloperBodyHash::calculate($body2);

        $this->assertNotSame($hash1, $hash2);
    }

    public function test_newline_in_body_changes_hash(): void
    {
        $body1 = '{"name":"test"}';
        $body2 = "{\"name\":\"test\"}\n";

        $hash1 = DeveloperBodyHash::calculate($body1);
        $hash2 = DeveloperBodyHash::calculate($body2);

        $this->assertNotSame($hash1, $hash2);
    }
}
