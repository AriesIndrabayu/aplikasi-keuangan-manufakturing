<?php

namespace Tests\Feature\Api;

use Tests\TestCase;

class MethodNotAllowedApiTest extends TestCase
{
    public function test_get_method_on_post_endpoint_returns_standard_405_response(): void
    {
        $response = $this->getJson(
            '/api/v1/foundation/test'
        );

        $response->assertStatus(405);

        $response->assertJson([
            'error' => [
                'code' => 'METHOD_NOT_ALLOWED',
                'message' => 'Metode HTTP yang digunakan tidak diizinkan untuk endpoint ini.',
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
