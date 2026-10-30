<?php

namespace App\Support\Security;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

class DeveloperCanonicalRequest
{
    /**
     * Build the canonical request string.
     *
     * Format:
     * METHOD
     * PATH
     * TIMESTAMP
     * NONCE
     * BODY_HASH
     */
    public static function build(
        string $method,
        string $path,
        string $timestamp,
        string $nonce,
        string $bodyHash,
    ): string {
        $method = strtoupper(trim($method));
        $path = trim($path);
        $timestamp = trim($timestamp);
        $nonce = trim($nonce);
        $bodyHash = strtolower(trim($bodyHash));

        self::validateMethod($method);
        self::validatePath($path);
        self::validateTimestamp($timestamp);
        self::validateNonce($nonce);
        self::validateBodyHash($bodyHash);

        return implode("\n", [
            $method,
            $path,
            $timestamp,
            $nonce,
            $bodyHash,
        ]);
    }

    private static function validateMethod(string $method): void
    {
        if ($method === '') {
            throw new InvalidArgumentException(
                'Canonical request method cannot be empty.'
            );
        }
    }

    private static function validatePath(string $path): void
    {
        if ($path === '' || ! str_starts_with($path, '/')) {
            throw new InvalidArgumentException(
                'Canonical request path must start with /.'
            );
        }
    }

    private static function validateTimestamp(string $timestamp): void
    {
        if ($timestamp === '') {
            throw new InvalidArgumentException(
                'Canonical request timestamp cannot be empty.'
            );
        }

        if (! ctype_digit($timestamp)) {
            throw new InvalidArgumentException(
                'Canonical request timestamp is invalid.'
            );
        }

        try {
            CarbonImmutable::createFromTimestamp(
                (int) $timestamp
            );
        } catch (\Throwable) {
            throw new InvalidArgumentException(
                'Canonical request timestamp is invalid.'
            );
        }
    }

    private static function validateNonce(string $nonce): void
    {
        if (! DeveloperNonce::isValid($nonce)) {
            throw new InvalidArgumentException(
                'Canonical request nonce is invalid.'
            );
        }
    }

    private static function validateBodyHash(string $bodyHash): void
    {
        if (! DeveloperBodyHash::isValid($bodyHash)) {
            throw new InvalidArgumentException(
                'Canonical request body hash is invalid.'
            );
        }
    }
}
