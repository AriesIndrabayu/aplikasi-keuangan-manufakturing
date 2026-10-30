<?php

namespace App\Services\Developer;

use App\Models\DeveloperCredential;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DeveloperSecretService
{
    /**
     * Generate a cryptographically secure developer secret.
     */
    public function generate(): string
    {
        return Str::random(64);
    }

    /**
     * Hash a developer secret before persistence.
     */
    public function hash(string $secret): string
    {
        return Hash::make($secret);
    }

    /**
     * Verify a plaintext secret against the stored hash.
     */
    public function verify(
        DeveloperCredential $credential,
        string $secret
    ): bool {
        return Hash::check(
            $secret,
            $credential->developer_secret
        );
    }
}
