<?php

namespace App\Services\User;

use App\Models\User;
use RuntimeException;

class UserIntegrityService
{
    /**
     * Build deterministic payload for User ECRT.
     *
     * Only security-sensitive attributes that must be protected
     * against database tampering are included.
     */
    public function buildPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'email' => $user->email,
            'password_hash' => $user->password_hash,
            'is_blocked' => (bool) $user->is_blocked,
            'is_developer' => (bool) $user->is_developer,
            'developer_seed' => $user->developer_seed,
            'created_at' => $user->created_at?->toISOString(),
        ];
    }

    /**
     * Generate ECRT using HMAC-SHA256.
     */
    public function generate(User $user): string
    {
        $secret = config('security.ecrt.secret');

        if (! is_string($secret) || $secret === '') {
            throw new RuntimeException('ECRT secret is not configured.');
        }

        $payload = $this->buildPayload($user);

        ksort($payload);

        $message = json_encode(
            $payload,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );

        if ($message === false) {
            throw new RuntimeException('Unable to encode ECRT payload.');
        }

        return hash_hmac(
            'sha256',
            $message,
            $secret
        );
    }

    /**
     * Validate User ECRT using constant-time comparison.
     */
    public function validate(User $user): bool
    {
        if (! is_string($user->ecrt) || $user->ecrt === '') {
            return false;
        }

        $expected = $this->generate($user);

        return hash_equals(
            $expected,
            $user->ecrt
        );
    }

    /**
     * Generate and assign ECRT to the User model.
     */
    public function refresh(User $user): string
    {
        $ecrt = $this->generate($user);

        $user->ecrt = $ecrt;

        return $ecrt;
    }
}
