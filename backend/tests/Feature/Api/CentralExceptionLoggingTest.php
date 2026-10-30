<?php

namespace Tests\Feature\Api;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class CentralExceptionLoggingTest extends TestCase
{
    public function test_api_exception_is_logged_with_request_context(): void
    {
        $response = $this->getJson(
            '/api/v1/testing/exception-log'
        );

        $response->assertStatus(500);

        $payload = $response->getData(true);

        $this->assertSame(
            'INTERNAL_SERVER_ERROR',
            $payload['error']['code']
        );

        $this->assertSame(
            'Terjadi kesalahan pada server.',
            $payload['error']['message']
        );

        $this->assertArrayHasKey(
            'request_id',
            $payload['meta']
        );

        $requestId = $payload['meta']['request_id'];

        $filename = sprintf(
            'log_%s_%s.log',
            now()->format('dmY'),
            now()->format('H'),
        );

        $logPath = storage_path(
            'logs/'.$filename
        );

        $this->assertTrue(
            File::exists($logPath),
            "Expected log file does not exist: {$logPath}"
        );

        $contents = File::get($logPath);

        $this->assertStringContainsString(
            'API exception occurred.',
            $contents
        );

        $this->assertStringContainsString(
            'RuntimeException',
            $contents
        );

        $this->assertStringContainsString(
            'Database connection failed internally.',
            $contents
        );

        $this->assertStringContainsString(
            $requestId,
            $contents
        );
    }
}
