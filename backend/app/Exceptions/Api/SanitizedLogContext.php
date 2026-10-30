<?php

namespace App\Exceptions\Api;

use Illuminate\Http\Request;

class SanitizedLogContext
{
    /**
     * Fields that must never be written to logs in plain text.
     */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'new_password',

        'token',
        'access_token',
        'refresh_token',

        'api_key',
        'apikey',
        'x-api-key',

        'secret',
        'client_secret',

        'authorization',
        'cookie',
    ];

    /**
     * Build a sanitized request context for application logging.
     */
    public static function make(Request $request): array
    {
        return [
            'method' => $request->method(),
            'uri' => $request->path(),
            'ip' => $request->ip(),
            'headers' => self::sanitize(
                $request->headers->all()
            ),
            'input' => self::sanitize(
                $request->except(self::SENSITIVE_KEYS)
            ),
        ];
    }

    /**
     * Recursively sanitize sensitive values.
     */
    public static function sanitize(mixed $value): mixed
    {
        if (is_array($value)) {
            $result = [];

            foreach ($value as $key => $item) {
                if (
                    is_string($key)
                    && self::isSensitiveKey($key)
                ) {
                    $result[$key] = '[REDACTED]';

                    continue;
                }

                $result[$key] = self::sanitize($item);
            }

            return $result;
        }

        return $value;
    }

    private static function isSensitiveKey(string $key): bool
    {
        return in_array(
            strtolower($key),
            self::SENSITIVE_KEYS,
            true
        );
    }
}
