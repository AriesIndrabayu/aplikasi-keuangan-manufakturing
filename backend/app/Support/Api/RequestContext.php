<?php

namespace App\Support\Api;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RequestContext
{
    /**
     * Resolve the correlation/request ID for the current request.
     */
    public static function requestId(?Request $request = null): string
    {
        $request ??= request();

        $requestId = $request->attributes->get('request_id');

        if (is_string($requestId) && $requestId !== '') {
            return $requestId;
        }

        $requestId = $request->header('X-Request-ID');

        if (! is_string($requestId) || $requestId === '') {
            $requestId = (string) Str::ulid();
        }

        self::set($requestId, $request);

        return $requestId;
    }

    /**
     * Attach the request ID to the current request context.
     */
    public static function set(
        string $requestId,
        ?Request $request = null,
    ): void {
        $request ??= request();

        $request->attributes->set(
            'request_id',
            $requestId,
        );
    }
}
