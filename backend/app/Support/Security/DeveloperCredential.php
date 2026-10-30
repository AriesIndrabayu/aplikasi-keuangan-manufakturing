<?php

namespace App\Support\Security;

use RuntimeException;

final class DeveloperCredential
{
    /**
     * Get the configured developer key.
     */
    public static function key(): string
    {
        $key = config('developer.key');

        if (! is_string($key) || trim($key) === '') {
            throw new RuntimeException(
                'Developer key is not configured.'
            );
        }

        return trim($key);
    }

    /**
     * Get the configured bootstrap secret.
     */
    public static function bootstrapSecret(): string
    {
        $secret = config('developer.bootstrap_secret');

        if (! is_string($secret) || $secret === '') {
            throw new RuntimeException(
                'Bootstrap secret is not configured.'
            );
        }

        if (strlen($secret) !== 64) {
            throw new RuntimeException(
                'Bootstrap secret must be a 64-character hexadecimal string.'
            );
        }

        if (! ctype_xdigit($secret)) {
            throw new RuntimeException(
                'Bootstrap secret must contain only hexadecimal characters.'
            );
        }

        return $secret;
    }

    /**
     * Get the configured signature TTL in seconds.
     */
    public static function signatureTtl(): int
    {
        $ttl = config('developer.signature_ttl');

        if (! is_int($ttl) || $ttl <= 0) {
            throw new RuntimeException(
                'Developer signature TTL is invalid.'
            );
        }

        return $ttl;
    }

    /**
     * Get the allowed clock skew in seconds.
     */
    public static function clockSkew(): int
    {
        $skew = config('developer.clock_skew');

        if (! is_int($skew) || $skew < 0) {
            throw new RuntimeException(
                'Developer clock skew is invalid.'
            );
        }

        return $skew;
    }
}
