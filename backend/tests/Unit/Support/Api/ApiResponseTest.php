<?php

namespace Tests\Unit\Support\Api;

use App\Support\Api\ApiResponse;
use Illuminate\Http\Response;
use Tests\TestCase;

class ApiResponseTest extends TestCase
{
    public function test_success_returns_standard_response(): void
    {
        $response = app(ApiResponse::class)->success([
            'message' => 'API Foundation Test',
            'processed' => true,
        ]);

        $this->assertSame(
            200,
            $response->getStatusCode()
        );

        $payload = $response->getData(true);

        $this->assertArrayHasKey('data', $payload);
        $this->assertArrayHasKey('meta', $payload);

        $this->assertSame(
            'API Foundation Test',
            $payload['data']['message']
        );

        $this->assertTrue(
            $payload['data']['processed']
        );

        $this->assertArrayHasKey(
            'api_version',
            $payload['meta']
        );

        $this->assertArrayHasKey(
            'timestamp',
            $payload['meta']
        );

        $this->assertArrayHasKey(
            'request_id',
            $payload['meta']
        );

        $this->assertSame(
            'v1',
            $payload['meta']['api_version']
        );
    }

    public function test_created_returns_201(): void
    {
        $response = app(ApiResponse::class)->created([
            'id' => 1,
        ]);

        $this->assertSame(
            201,
            $response->getStatusCode()
        );

        $payload = $response->getData(true);

        $this->assertSame(
            1,
            $payload['data']['id']
        );

        $this->assertSame(
            'v1',
            $payload['meta']['api_version']
        );
    }

    public function test_no_content_returns_204(): void
    {
        $response = app(ApiResponse::class)->noContent();

        $this->assertInstanceOf(
            Response::class,
            $response
        );

        $this->assertSame(
            204,
            $response->getStatusCode()
        );

        $this->assertSame(
            '',
            $response->getContent()
        );
    }

    public function test_error_returns_standard_error_response(): void
    {
        $response = app(ApiResponse::class)->error(
            'PRODUCT_CODE_ALREADY_EXISTS'
        );

        $this->assertSame(
            400,
            $response->getStatusCode()
        );

        $payload = $response->getData(true);

        $this->assertArrayHasKey(
            'error',
            $payload
        );

        $this->assertSame(
            'PRODUCT_CODE_ALREADY_EXISTS',
            $payload['error']['code']
        );

        $this->assertSame(
            'Kode produk ":code" sudah ada.',
            $payload['error']['message']
        );

        $this->assertArrayHasKey(
            'meta',
            $payload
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

    public function test_error_resolves_dynamic_message(): void
    {
        $response = app(ApiResponse::class)->error(
            'PRODUCT_CODE_ALREADY_EXISTS',
            replacements: [
                'code' => 'PRD-001',
            ],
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

    public function test_error_supports_details(): void
    {
        $response = app(ApiResponse::class)->error(
            'VALIDATION_ERROR',
            status: 422,
            details: [
                'code' => [
                    'Kode produk wajib diisi.',
                ],
            ],
        );

        $this->assertSame(
            422,
            $response->getStatusCode()
        );

        $payload = $response->getData(true);

        $this->assertSame(
            'VALIDATION_ERROR',
            $payload['error']['code']
        );

        $this->assertSame(
            'Data yang dikirim tidak valid.',
            $payload['error']['message']
        );

        $this->assertSame(
            [
                'code' => [
                    'Kode produk wajib diisi.',
                ],
            ],
            $payload['error']['details']
        );
    }

    public function test_error_rejects_unregistered_error_code(): void
    {
        $this->expectException(
            \InvalidArgumentException::class
        );

        app(ApiResponse::class)->error(
            'UNKNOWN_ERROR_CODE'
        );
    }

    public function test_internal_server_error_returns_standard_error_response(): void
    {
        $response = app(ApiResponse::class)->error(
            code: 'INTERNAL_SERVER_ERROR',
            status: 500,
        );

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
