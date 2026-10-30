<?php

namespace Tests\Feature\Api;

use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class RateLimiterIntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear(
            '127.0.0.1'
        );
    }

    public function test_rate_limiter_returns_standard_429_response(): void
    {
        $url = '/api/v1/testing/rate-limit';

        $first = $this->getJson($url);

        $first->assertStatus(200);

        $second = $this->getJson($url);

        $second->assertStatus(200);

        $third = $this->getJson($url);

        $third->assertStatus(429);

        $third->assertJson([
            'error' => [
                'code' => 'RATE_LIMIT_EXCEEDED',
                'message' => 'Terlalu banyak permintaan. Silakan coba lagi nanti.',
            ],
        ]);

        $third->assertJsonStructure([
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

    public function test_rate_limiter_returns_retry_after_header(): void
    {
        $url = '/api/v1/testing/rate-limit';

        $this->getJson($url)
            ->assertStatus(200);

        $this->getJson($url)
            ->assertStatus(200);

        $third = $this->getJson($url);

        $third->assertStatus(429);

        $third->assertHeader('Retry-After');

        $retryAfter = $third->headers->get('Retry-After');

        $this->assertNotNull($retryAfter);

        $this->assertIsNumeric($retryAfter);

        $this->assertGreaterThanOrEqual(
            0,
            (int) $retryAfter
        );

        $third->assertJson([
            'error' => [
                'code' => 'RATE_LIMIT_EXCEEDED',
                'message' => 'Terlalu banyak permintaan. Silakan coba lagi nanti.',
            ],
        ]);

        $third->assertJsonStructure([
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
