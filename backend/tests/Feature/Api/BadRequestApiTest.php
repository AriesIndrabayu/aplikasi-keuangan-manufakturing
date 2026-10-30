<?php

namespace Tests\Feature\Api;

use App\Exceptions\Api\BadRequestException;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class BadRequestApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::post('/api/v1/test/bad-request', function () {
            throw new BadRequestException;
        });
    }

    public function test_bad_request_exception_returns_standard_api_response(): void
    {
        $response = $this->postJson(
            '/api/v1/test/bad-request'
        );

        $response->assertStatus(400);

        $response->assertJson([
            'error' => [
                'code' => 'BAD_REQUEST',
                'message' => 'Permintaan tidak dapat diproses.',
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
