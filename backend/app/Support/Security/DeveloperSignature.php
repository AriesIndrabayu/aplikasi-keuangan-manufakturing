<?php

namespace App\Support\Security;

use InvalidArgumentException;

class DeveloperSignature
{
    /**
     * Generate HMAC-SHA256 signature from canonical request.
     *
     * @return string 64-character lowercase hexadecimal signature.
     */
    public static function generate(
        string $canonicalRequest,
        string $developerSecret,
    ): string {
        if ($canonicalRequest === '') {
            throw new InvalidArgumentException(
                'Canonical request cannot be empty.'
            );
        }

        if ($developerSecret === '') {
            throw new InvalidArgumentException(
                'Developer secret cannot be empty.'
            );
        }

        return hash_hmac(
            'sha256',
            $canonicalRequest,
            $developerSecret,
        );
    }

    /**
     * Verify a signature against the canonical request and secret.
     */
    public static function verify(
        string $canonicalRequest,
        string $developerSecret,
        string $signature,
    ): bool {
        if (
            $canonicalRequest === '' ||
            $developerSecret === '' ||
            ! self::isValid($signature)
        ) {
            return false;
        }

        $expected = self::generate(
            $canonicalRequest,
            $developerSecret,
        );

        return hash_equals($expected, strtolower(trim($signature)));
    }

    /**
     * Determine whether a signature has a valid format.
     */
    public static function isValid(string $signature): bool
    {
        $signature = trim($signature);

        return preg_match(
            '/^[a-f0-9]{64}$/i',
            $signature
        ) === 1;
    }
}
