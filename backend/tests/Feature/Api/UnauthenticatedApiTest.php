<?php

namespace Tests\Feature\Api;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class UnauthenticatedApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/api/v1/test/unauthenticated', function () {
            throw new AuthenticationException;
        });
    }

    public function test_authentication_exception_returns_standard_api_response(): void
    {
        $response = $this->getJson(
            '/api/v1/test/unauthenticated'
        );

        $response->assertStatus(401);

        $response->assertJson([
            'error' => [
                'code' => 'UNAUTHENTICATED',
                'message' => 'Autentikasi diperlukan.',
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
    }
}
