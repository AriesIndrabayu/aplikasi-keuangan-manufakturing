<?php

namespace Tests\Feature\Api;

use App\Exceptions\Api\ApiExceptionMapper;
use RuntimeException;
use Tests\TestCase;

class InternalServerErrorApiTest extends TestCase
{
    public function test_unknown_exception_returns_standard_500_response(): void
    {
        $exception = new RuntimeException(
            'Sensitive internal database error.'
        );

        $response = app(ApiExceptionMapper::class)
            ->render($exception);

        $this->assertNotNull($response);

        $this->assertSame(
            500,
            $response->getStatusCode()
        );

        $payload = $response->getData(true);

        $this->assertSame(
            'INTERNAL_SERVER_ERROR',
            $payload['error']['code']
        );

        $this->assertSame(
            'Terjadi kesalahan pada server.',
            $payload['error']['message']
        );

        $this->assertArrayNotHasKey(
            'details',
            $payload['error']
        );

        $this->assertArrayNotHasKey(
            'exception',
            $payload['error']
        );

        $this->assertArrayNotHasKey(
            'file',
            $payload['error']
        );

        $this->assertArrayNotHasKey(
            'line',
            $payload['error']
        );

        $this->assertArrayNotHasKey(
            'trace',
            $payload['error']
        );
    }
}
