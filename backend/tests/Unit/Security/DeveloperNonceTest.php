<?php

namespace Tests\Unit\Security;

use App\Support\Security\DeveloperNonce;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class DeveloperNonceTest extends TestCase
{
    public function test_generates_64_character_hexadecimal_nonce(): void
    {
        $nonce = DeveloperNonce::generate();

        $this->assertIsString($nonce);
        $this->assertSame(64, strlen($nonce));
        $this->assertTrue(ctype_xdigit($nonce));
    }

    public function test_accepts_valid_nonce_once(): void
    {
        Cache::flush();

        $nonce = DeveloperNonce::generate();

        $this->assertTrue(
            DeveloperNonce::consume($nonce)
        );
    }

    public function test_rejects_reused_nonce(): void
    {
        Cache::flush();

        $nonce = DeveloperNonce::generate();

        $this->assertTrue(
            DeveloperNonce::consume($nonce)
        );

        $this->assertFalse(
            DeveloperNonce::consume($nonce)
        );
    }

    public function test_rejects_empty_nonce(): void
    {
        $this->assertFalse(
            DeveloperNonce::consume('')
        );
    }

    public function test_rejects_invalid_nonce(): void
    {
        $invalidNonces = [
            'abc',
            str_repeat('g', 64),
            str_repeat('a', 63),
            str_repeat('a', 65),
            'not-a-valid-nonce',
        ];

        foreach ($invalidNonces as $nonce) {
            $this->assertFalse(
                DeveloperNonce::consume($nonce)
            );
        }
    }

    public function test_different_nonces_are_independent(): void
    {
        Cache::flush();

        $nonceA = DeveloperNonce::generate();
        $nonceB = DeveloperNonce::generate();

        $this->assertNotSame($nonceA, $nonceB);

        $this->assertTrue(
            DeveloperNonce::consume($nonceA)
        );

        $this->assertTrue(
            DeveloperNonce::consume($nonceB)
        );

        $this->assertFalse(
            DeveloperNonce::consume($nonceA)
        );

        $this->assertFalse(
            DeveloperNonce::consume($nonceB)
        );
    }

    public function test_nonce_is_stored_in_cache(): void
    {
        Cache::flush();

        $nonce = DeveloperNonce::generate();

        $this->assertTrue(
            DeveloperNonce::consume($nonce)
        );

        $cacheKey = 'developer:nonce:'.hash('sha256', $nonce);

        $this->assertTrue(
            Cache::has($cacheKey)
        );
    }

    public function test_consume_is_atomic_for_the_same_nonce(): void
    {
        Cache::flush();

        $nonce = DeveloperNonce::generate();

        $results = [
            DeveloperNonce::consume($nonce),
            DeveloperNonce::consume($nonce),
        ];

        $this->assertSame(
            1,
            count(array_filter(
                $results,
                static fn (bool $result): bool => $result === true
            ))
        );

        $this->assertSame(
            1,
            count(array_filter(
                $results,
                static fn (bool $result): bool => $result === false
            ))
        );
    }

    public function test_invalid_nonce_does_not_create_cache_entry(): void
    {
        Cache::flush();

        $nonce = str_repeat('g', 64);

        $this->assertFalse(
            DeveloperNonce::consume($nonce)
        );

        $cacheKey = 'developer:nonce:'.hash('sha256', $nonce);

        $this->assertFalse(
            Cache::has($cacheKey)
        );
    }

    public function test_expired_nonce_can_be_consumed_again(): void
    {
        $nonce = DeveloperNonce::generate();

        $key = 'developer:nonce:'.hash('sha256', $nonce);

        Cache::put(
            $key,
            true,
            now()->subSecond(),
        );

        $this->assertTrue(
            DeveloperNonce::consume($nonce)
        );
    }
}
