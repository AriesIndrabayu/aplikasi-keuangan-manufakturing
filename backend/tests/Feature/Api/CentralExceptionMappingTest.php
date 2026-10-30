<?php

namespace Tests\Feature\Api;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CentralExceptionMappingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::get(
            '/api/v1/testing/central-exception',
            function (): never {
                throw new \RuntimeException(
                    'Internal database connection failure.'
                );
            }
        );
    }

    public function test_api_exception_is_mapped_through_central_handler(): void
    {
        $response = $this->getJson(
            '/api/v1/testing/central-exception'
        );

        $response->assertStatus(500);

        $response->assertJson([
            'error' => [
                'code' => 'INTERNAL_SERVER_ERROR',
                'message' => 'Terjadi kesalahan pada server.',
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

        $payload = $response->json();

        $this->assertStringNotContainsString(
            'Internal database connection failure.',
            json_encode($payload)
        );

        $this->assertStringNotContainsString(
            'RuntimeException',
            json_encode($payload)
        );
    }
}
