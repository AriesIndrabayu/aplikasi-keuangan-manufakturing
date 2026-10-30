<?php

namespace App\Support\Security;

use RuntimeException;

class DeveloperBodyHash
{
    private const ALGORITHM = 'sha256';

    private const HASH_LENGTH = 64;

    /**
     * Calculate SHA-256 hash from the raw request body.
     */
    public static function calculate(string $body): string
    {
        return hash(self::ALGORITHM, $body);
    }

    /**
     * Validate a body hash format.
     */
    public static function isValid(string $hash): bool
    {
        return preg_match(
            '/^[a-fA-F0-9]{'.self::HASH_LENGTH.'}$/',
            trim($hash)
        ) === 1;
    }

    /**
     * Verify a supplied body hash against the raw body.
     */
    public static function verify(
        string $body,
        string $hash
    ): bool {
        $hash = trim($hash);

        if (! self::isValid($hash)) {
            return false;
        }

        return hash_equals(
            self::calculate($body),
            strtolower($hash)
        );
    }

    /**
     * Calculate the body hash and throw when the result
     * cannot be represented as a valid SHA-256 hash.
     */
    public static function calculateValidated(string $body): string
    {
        $hash = self::calculate($body);

        if (! self::isValid($hash)) {
            throw new RuntimeException(
                'Generated body hash is invalid.'
            );
        }

        return $hash;
    }
}
