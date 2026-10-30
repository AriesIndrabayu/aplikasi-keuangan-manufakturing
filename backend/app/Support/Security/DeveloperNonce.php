<?php

namespace App\Support\Security;

use Illuminate\Support\Facades\Cache;

class DeveloperNonce
{
    private const PREFIX = 'developer:nonce:';

    private const NONCE_BYTES = 32;

    public static function generate(): string
    {
        return bin2hex(random_bytes(self::NONCE_BYTES));
    }

    public static function consume(string $nonce): bool
    {
        $nonce = trim($nonce);

        if (! self::isValid($nonce)) {
            return false;
        }

        $key = self::cacheKey($nonce);

        return Cache::add(
            $key,
            true,
            now()->addSeconds(
                DeveloperCredential::signatureTtl()
            )
        );
    }

    public static function isValid(string $nonce): bool
    {
        return preg_match(
            '/^[a-fA-F0-9]{64}$/',
            trim($nonce)
        ) === 1;
    }

    private static function cacheKey(string $nonce): string
    {
        return self::PREFIX.hash('sha256', $nonce);
    }
}
