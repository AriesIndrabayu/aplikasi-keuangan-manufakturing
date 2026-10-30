<?php

namespace Tests\Feature\Api;

use App\Exceptions\Api\ApiExceptionMapper;
use App\Exceptions\Api\BusinessException;
use Tests\TestCase;

class BusinessExceptionApiTest extends TestCase
{
    public function test_business_exception_returns_standard_api_response(): void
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

    public function test_business_exception_supports_replacement_values(): void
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
}
