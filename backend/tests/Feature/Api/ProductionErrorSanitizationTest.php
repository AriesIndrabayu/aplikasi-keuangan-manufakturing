<?php

namespace Tests\Feature\Api;

use App\Exceptions\Api\ApiExceptionMapper;
use RuntimeException;
use Tests\TestCase;

class ProductionErrorSanitizationTest extends TestCase
{
    public function test_unknown_exception_does_not_expose_internal_message(): void
    {
        $exception = new RuntimeException(
            'Database connection failed: password=SECRET123 '.
            'at D:\\internal\\app\\database.php:99'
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

        $this->assertArrayHasKey(
            'request_id',
            $payload['meta']
        );

        $json = json_encode($payload);

        $this->assertStringNotContainsString(
            'Database connection failed',
            $json
        );

        $this->assertStringNotContainsString(
            'SECRET123',
            $json
        );

        $this->assertStringNotContainsString(
            'database.php',
            $json
        );

        $this->assertStringNotContainsString(
            'D:\\internal',
            $json
        );
    }
}
