<?php

namespace Tests\Unit\Exceptions\Api;

use App\Exceptions\Api\ConflictException;
use Tests\TestCase;

class ConflictExceptionTest extends TestCase
{
    public function test_conflict_exception_contains_error_code_and_409_status(): void
    {
        $exception = new ConflictException(
            'PRODUCT_CODE_ALREADY_EXISTS',
            [
                'code' => 'PRD-001',
            ]
        );

        $this->assertSame(
            'PRODUCT_CODE_ALREADY_EXISTS',
            $exception->errorCode()
        );

        $this->assertSame(
            409,
            $exception->status()
        );

        $this->assertSame(
            [
                'code' => 'PRD-001',
            ],
            $exception->replacements()
        );
    }
}
