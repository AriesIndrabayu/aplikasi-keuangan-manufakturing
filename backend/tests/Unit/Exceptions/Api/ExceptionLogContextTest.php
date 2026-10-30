<?php

namespace Tests\Unit\Exceptions\Api;

use App\Exceptions\Api\ExceptionLogContext;
use RuntimeException;
use Tests\TestCase;

class ExceptionLogContextTest extends TestCase
{
    public function test_exception_log_context_contains_exception_information(): void
    {
        $exception = new RuntimeException(
            'Database connection failed internally.'
        );

        $context = ExceptionLogContext::make(
            $exception
        );

        $this->assertSame(
            RuntimeException::class,
            $context['exception']
        );

        $this->assertSame(
            'Database connection failed internally.',
            $context['message']
        );

        $this->assertArrayHasKey(
            'trace',
            $context
        );

        $this->assertIsString(
            $context['trace']
        );
    }
}
