<?php

namespace App\Exceptions\Api;

use App\Support\Api\RequestContext;
use Illuminate\Http\Request;
use Throwable;

class ExceptionLogContext
{
    /**
     * Build structured logging context for an exception.
     *
     * This context is intended for application logs only.
     */
    public static function make(
        Throwable $exception,
        ?Request $request = null,
    ): array {
        $request ??= request();

        return [
            'exception' => $exception::class,
            'message' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString(),
            'request_id' => RequestContext::requestId($request),
            'request' => SanitizedLogContext::make($request),
        ];
    }
}
