<?php

namespace App\Exceptions\Api;

use RuntimeException;

class BadRequestException extends RuntimeException
{
    public function status(): int
    {
        return 400;
    }

    public function errorCode(): string
    {
        return 'BAD_REQUEST';
    }
}
