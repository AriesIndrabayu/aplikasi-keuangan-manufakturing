<?php

namespace Tests\Feature\Api;

use App\Exceptions\Api\ApiExceptionMapper;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Tests\TestCase;

class RateLimitApiTest extends TestCase
{
    public function test_rate_limit_exception_returns_standard_api_response(): void
    {
        $response = app(ApiExceptionMapper::class)->render(
            new TooManyRequestsHttpException
        );

        $this->assertNotNull($response);

        $this->assertSame(
            429,
            $response->getStatusCode()
        );

        $payload = $response->getData(true);

        $this->assertSame(
            'RATE_LIMIT_EXCEEDED',
            $payload['error']['code']
        );

        $this->assertSame(
            'Terlalu banyak permintaan. Silakan coba lagi nanti.',
            $payload['error']['message']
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
}
