<?php

namespace Tests\Feature\Api;

use App\Exceptions\Api\ApiExceptionMapper;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class GatewayTimeoutApiTest extends TestCase
{
    public function test_gateway_timeout_exception_returns_standard_api_response(): void
    {
        $exception = new HttpException(
            504,
            'Upstream service did not respond in time.'
        );

        $response = app(ApiExceptionMapper::class)
            ->render($exception);

        $this->assertNotNull($response);

        $this->assertSame(
            504,
            $response->getStatusCode()
        );

        $payload = $response->getData(true);

        $this->assertSame(
            'GATEWAY_TIMEOUT',
            $payload['error']['code']
        );

        $this->assertSame(
            'Layanan upstream tidak memberikan respons tepat waktu.',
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
            'Upstream service did not respond in time.',
            json_encode($payload)
        );
    }
}
