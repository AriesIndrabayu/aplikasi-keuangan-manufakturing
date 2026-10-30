<?php

namespace App\Exceptions\Api;

use RuntimeException;

class ConflictException extends RuntimeException
{
    public function __construct(
        private readonly string $errorCode,
        private readonly array $replacements = [],
        string $message = '',
    ) {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return $this->errorCode;
    }

    public function replacements(): array
    {
        return $this->replacements;
    }

    public function status(): int
    {
        return 409;
    }
}
