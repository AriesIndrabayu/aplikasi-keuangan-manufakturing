<?php

namespace Tests\Feature\Api;

use App\Exceptions\Api\ConflictException;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ConflictApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::post('/api/v1/test/conflict', function () {
            throw new ConflictException(
                'PRODUCT_CODE_ALREADY_EXISTS',
                [
                    'code' => 'PRD-001',
                ]
            );
        });
    }

    public function test_conflict_exception_returns_standard_api_response(): void
    {
        $response = $this->postJson(
            '/api/v1/test/conflict'
        );

        $response->assertStatus(409);

        $response->assertJson([
            'error' => [
                'code' => 'PRODUCT_CODE_ALREADY_EXISTS',
                'message' => 'Kode produk "PRD-001" sudah ada.',
            ],
        ]);

        $response->assertJsonStructure([
            'error' => [
                'code',
                'message',
            ],
            'meta' => [
                'api_version',
                'timestamp',
                'request_id',
            ],
        ]);

        $this->assertArrayNotHasKey(
            'exception',
            $response->json()
        );

        $this->assertArrayNotHasKey(
            'file',
            $response->json()
        );

        $this->assertArrayNotHasKey(
            'line',
            $response->json()
        );

        $this->assertArrayNotHasKey(
            'trace',
            $response->json()
        );
    }
}
