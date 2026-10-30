<?php

namespace App\Exceptions\Api;

use RuntimeException;

class DeveloperSecurityException extends RuntimeException
{
    public function __construct(
        string $message,
        private readonly int $httpStatus = 400,
        private readonly string $errorCode = 'BAD_REQUEST',
        ?\Throwable $previous = null,
    ) {
        parent::__construct(
            $message,
            0,
            $previous,
        );
    }

    public function status(): int
    {
        return $this->httpStatus;
    }

    public function errorCode(): string
    {
        return $this->errorCode;
    }
}
