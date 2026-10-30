<?php

namespace App\Exceptions\Api;

use RuntimeException;
use Throwable;

class BusinessException extends RuntimeException
{
    public function __construct(
        private string $errorCode,
        private int $status = 422,
        private array $replacements = [],
        ?string $message = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct(
            $message ?? $errorCode,
            0,
            $previous,
        );
    }

    public function errorCode(): string
    {
        return $this->errorCode;
    }

    public function status(): int
    {
        return $this->status;
    }

    public function replacements(): array
    {
        return $this->replacements;
    }
}
