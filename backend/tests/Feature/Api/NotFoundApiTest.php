<?php

namespace Tests\Feature\Api;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class NotFoundApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/api/v1/test/model-not-found', function () {
            throw new ModelNotFoundException;
        });
    }

    public function test_unknown_api_route_returns_standard_not_found_response(): void
    {
        $response = $this->getJson(
            '/api/v1/resource-that-does-not-exist'
        );

        $response->assertStatus(404);

        $response->assertJson([
            'error' => [
                'code' => 'RESOURCE_NOT_FOUND',
                'message' => 'Data yang diminta tidak ditemukan.',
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

    public function test_model_not_found_returns_standard_not_found_response(): void
    {
        $response = $this->getJson(
            '/api/v1/test/model-not-found'
        );

        $response->assertStatus(404);

        $response->assertJson([
            'error' => [
                'code' => 'RESOURCE_NOT_FOUND',
                'message' => 'Data yang diminta tidak ditemukan.',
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
