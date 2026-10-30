<?php

namespace Tests\Feature\Api;

use App\Exceptions\Api\ApiExceptionMapper;
use App\Exceptions\Api\BusinessException;
use App\Exceptions\Api\ConflictException;
use App\Support\Validation\Rules;
use Tests\TestCase;

class BusinessDomainExceptionIntegrationTest extends TestCase
{
    public function test_business_exception_uses_reusable_error_catalog_and_standard_response(): void
    {
        $exception = new BusinessException(
            'WORK_ORDER_INVALID_STATE'
        );

        $response = app(ApiExceptionMapper::class)
            ->render($exception);

        $this->assertNotNull($response);

        $this->assertSame(
            422,
            $response->getStatusCode()
        );

        $payload = $response->getData(true);

        $this->assertSame(
            'WORK_ORDER_INVALID_STATE',
            $payload['error']['code']
        );

        $this->assertSame(
            'Status work order tidak memungkinkan tindakan ini.',
            $payload['error']['message']
        );

        $this->assertArrayNotHasKey(
            'details',
            $payload['error']
        );

        $this->assertSame(
            'v1',
            $payload['meta']['api_version']
        );

        $this->assertArrayHasKey(
            'timestamp',
            $payload['meta']
        );

        $this->assertArrayHasKey(
            'request_id',
            $payload['meta']
        );
    }

    public function test_business_exception_supports_dynamic_replacement(): void
    {
        $exception = new BusinessException(
            'PRODUCT_CODE_ALREADY_EXISTS',
            409,
            [
                'code' => 'PRD-001',
            ],
        );

        $response = app(ApiExceptionMapper::class)
            ->render($exception);

        $this->assertNotNull($response);

        $this->assertSame(
            409,
            $response->getStatusCode()
        );

        $payload = $response->getData(true);

        $this->assertSame(
            'PRODUCT_CODE_ALREADY_EXISTS',
            $payload['error']['code']
        );

        $this->assertSame(
            'Kode produk "PRD-001" sudah ada.',
            $payload['error']['message']
        );
    }

    public function test_conflict_exception_remains_409_after_business_exception_mapping(): void
    {
        $exception = new ConflictException(
            'PRODUCT_CODE_ALREADY_EXISTS',
            [
                'code' => 'PRD-002',
            ],
        );

        $response = app(ApiExceptionMapper::class)
            ->render($exception);

        $this->assertNotNull($response);

        $this->assertSame(
            409,
            $response->getStatusCode()
        );

        $payload = $response->getData(true);

        $this->assertSame(
            'PRODUCT_CODE_ALREADY_EXISTS',
            $payload['error']['code']
        );

        $this->assertSame(
            'Kode produk "PRD-002" sudah ada.',
            $payload['error']['message']
        );
    }

    public function test_reusable_validation_rules_remain_available(): void
    {
        $this->assertSame(
            [
                'required',
                'string',
                'max:100',
            ],
            Rules::requiredString(100)
        );

        $this->assertSame(
            [
                'required',
                'string',
                'max:50',
                'alpha_dash',
            ],
            Rules::compose(
                Rules::requiredString(50),
                ['alpha_dash'],
            )
        );
    }
}
