<?php

namespace Tests\Feature\Api;

use App\Exceptions\Api\ApiExceptionMapper;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ServiceUnavailableApiTest extends TestCase
{
    public function test_service_unavailable_exception_returns_standard_api_response(): void
    {
        $exception = new HttpException(
            503,
            'Service is temporarily unavailable.'
        );

        $response = app(ApiExceptionMapper::class)
            ->render($exception);

        $this->assertNotNull($response);

        $this->assertSame(
            503,
            $response->getStatusCode()
        );

        $payload = $response->getData(true);

        $this->assertSame(
            'SERVICE_UNAVAILABLE',
            $payload['error']['code']
        );

        $this->assertSame(
            'Layanan sedang tidak tersedia.',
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

        $this->assertStringNotContainsString(
            'Service is temporarily unavailable.',
            json_encode($payload)
        );
    }
}
