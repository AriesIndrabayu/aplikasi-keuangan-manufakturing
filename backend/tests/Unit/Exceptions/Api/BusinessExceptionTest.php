<?php

namespace Tests\Unit\Exceptions\Api;

use App\Exceptions\Api\BusinessException;
use Tests\TestCase;

class BusinessExceptionTest extends TestCase
{
    public function test_business_exception_contains_error_code(): void
    {
        $exception = new BusinessException(
            'WORK_ORDER_INVALID_STATE'
        );

        $this->assertSame(
            'WORK_ORDER_INVALID_STATE',
            $exception->errorCode()
        );
    }

    public function test_business_exception_has_default_422_status(): void
    {
        $exception = new BusinessException(
            'WORK_ORDER_INVALID_STATE'
        );

        $this->assertSame(
            422,
            $exception->status()
        );
    }

    public function test_business_exception_supports_custom_status(): void
    {
        $exception = new BusinessException(
            'PRODUCT_CODE_ALREADY_EXISTS',
            409,
        );

        $this->assertSame(
            409,
            $exception->status()
        );
    }

    public function test_business_exception_supports_replacements(): void
    {
        $exception = new BusinessException(
            'PRODUCT_CODE_ALREADY_EXISTS',
            409,
            [
                'code' => 'PRD-001',
            ],
        );

        $this->assertSame(
            [
                'code' => 'PRD-001',
            ],
            $exception->replacements()
        );
    }

    public function test_business_exception_preserves_error_code_as_exception_message_when_message_is_not_provided(): void
    {
        $exception = new BusinessException(
            'WORK_ORDER_INVALID_STATE'
        );

        $this->assertSame(
            'WORK_ORDER_INVALID_STATE',
            $exception->getMessage()
        );
    }

    public function test_business_exception_supports_custom_internal_message(): void
    {
        $exception = new BusinessException(
            'WORK_ORDER_INVALID_STATE',
            422,
            [],
            'Work order cannot be finalized in current state.',
        );

        $this->assertSame(
            'Work order cannot be finalized in current state.',
            $exception->getMessage()
        );
    }
}
