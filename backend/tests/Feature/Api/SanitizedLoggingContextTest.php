<?php

namespace Tests\Feature\Api;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class SanitizedLoggingContextTest extends TestCase
{
    public function test_sensitive_request_data_is_not_written_to_log(): void
    {
        $response = $this->postJson(
            '/api/v1/testing/exception-log-sensitive',
            [
                'username' => 'tester',
                'password' => 'super-secret-password',
                'token' => 'super-secret-token',
                'api_key' => 'super-secret-api-key',
            ],
            [
                'Authorization' => 'Bearer super-secret-token',
                'X-API-Key' => 'super-secret-api-key',
            ],
        );

        $response->assertStatus(500);

        $filename = sprintf(
            'log_%s_%s.log',
            now()->format('dmY'),
            now()->format('H'),
        );

        $logPath = storage_path(
            'logs/'.$filename
        );

        $this->assertTrue(
            File::exists($logPath)
        );

        $contents = File::get($logPath);

        $this->assertStringContainsString(
            'Sensitive logging test exception.',
            $contents
        );

        $this->assertStringContainsString(
            'tester',
            $contents
        );

        $this->assertStringNotContainsString(
            'super-secret-password',
            $contents
        );

        $this->assertStringNotContainsString(
            'super-secret-token',
            $contents
        );

        $this->assertStringNotContainsString(
            'super-secret-api-key',
            $contents
        );
    }
}
