<?php

namespace App\Support\Api;

use InvalidArgumentException;

class ErrorMessageResolver
{
    /**
     * Resolve an error message from the API error catalog.
     *
     * @param  array<string, scalar|null>  $replacements
     */
    public function resolve(
        string $code,
        array $replacements = [],
    ): string {
        $error = config("errors.{$code}");

        if (! is_array($error) || ! isset($error['message'])) {
            throw new InvalidArgumentException(
                "API error code [{$code}] is not registered."
            );
        }

        $message = $error['message'];

        foreach ($replacements as $key => $value) {
            $message = str_replace(
                ':'.$key,
                (string) $value,
                $message
            );
        }

        return $message;
    }
}
