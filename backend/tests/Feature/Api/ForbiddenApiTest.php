<?php

namespace Tests\Feature\Api;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ForbiddenApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/api/v1/test/forbidden', function () {
            throw new AuthorizationException;
        });
    }

    public function test_authorization_exception_returns_standard_api_response(): void
    {
        $response = $this->getJson(
            '/api/v1/test/forbidden'
        );

        $response->assertStatus(403);

        $response->assertJson([
            'error' => [
                'code' => 'FORBIDDEN',
                'message' => 'Anda tidak memiliki izin untuk melakukan tindakan ini.',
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
