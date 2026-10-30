<?php

namespace App\Support\Logging;

use Illuminate\Support\Facades\Log;
use Throwable;

class ApplicationLogger
{
    /**
     * Log an informational application event.
     */
    public static function info(
        string $message,
        array $context = [],
    ): void {
        Log::channel('api')->info(
            $message,
            $context,
        );
    }

    /**
     * Log a warning application event.
     */
    public static function warning(
        string $message,
        array $context = [],
    ): void {
        Log::channel('api')->warning(
            $message,
            $context,
        );
    }

    /**
     * Log an application error.
     */
    public static function error(
        string $message,
        array $context = [],
    ): void {
        Log::channel('api')->error(
            $message,
            $context,
        );
    }

    /**
     * Log an operational error with structured context.
     */
    public static function errorWithContext(
        string $message,
        array $context = [],
    ): void {
        self::error(
            $message,
            $context,
        );
    }

    /**
     * Log an exception with structured context.
     */
    public static function exception(
        Throwable $exception,
        array $context = [],
    ): void {
        Log::channel('api')->error(
            $exception->getMessage(),
            array_merge(
                [
                    'exception' => $exception::class,
                    'trace' => $exception->getTraceAsString(),
                ],
                $context,
            ),
        );
    }
}
