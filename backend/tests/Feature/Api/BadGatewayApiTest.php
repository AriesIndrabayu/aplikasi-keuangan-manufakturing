<?php

namespace Tests\Feature\Api;

use App\Exceptions\Api\ApiExceptionMapper;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class BadGatewayApiTest extends TestCase
{
    public function test_bad_gateway_exception_returns_standard_api_response(): void
    {
        $exception = new HttpException(
            502,
            'Upstream service returned an invalid response.'
        );

        $response = app(ApiExceptionMapper::class)
            ->render($exception);

        $this->assertNotNull($response);

        $this->assertSame(
            502,
            $response->getStatusCode()
        );

        $payload = $response->getData(true);

        $this->assertSame(
            'BAD_GATEWAY',
            $payload['error']['code']
        );

        $this->assertSame(
            'Layanan upstream memberikan respons yang tidak valid.',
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
            'Upstream service returned an invalid response.',
            json_encode($payload)
        );
    }
}
