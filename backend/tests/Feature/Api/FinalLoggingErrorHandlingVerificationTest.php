<?php

namespace Tests\Feature\Api;

// use App\Support\Logging\ApplicationLogger;
// use Illuminate\Support\Facades\File;
// use Tests\TestCase;

use App\Models\LicenseKey;
use App\Services\License\LicenseIntegrityService;
use App\Support\Logging\ApplicationLogger;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class FinalLoggingErrorHandlingVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_application_logging_and_error_handling_are_operational(): void
    {
        ApplicationLogger::info(
            'Final logging verification.',
            [
                'module' => 'foundation',
                'operation' => 'final-verification',
            ],
        );

        $license = LicenseKey::create([
            'key' => 'AJP-LOGGING-TEST',
            'expired_date' => CarbonImmutable::now()
                ->addYear()
                ->toDateString(),
            'type_signature' => 'production',
            'company_name' => 'PT AJP Logging Test',
            'is_active' => true,
            'is_trial' => false,
            'bind_domain' => null,
            'bind_ip' => null,
            'ecrt' => '',
        ]);

        app(LicenseIntegrityService::class)
            ->refresh($license);

        $response = $this->withHeaders([
            'X-License-Key' => $license->key,
        ])->postJson(
            '/api/v1/foundation/test',
            [],
            [
                'Accept' => 'application/json',
            ],
        );

        $response->assertStatus(422);

        $payload = $response->json();

        $this->assertSame(
            'VALIDATION_ERROR',
            $payload['error']['code']
        );

        $this->assertSame(
            'v1',
            $payload['meta']['api_version']
        );

        $this->assertNotEmpty(
            $payload['meta']['request_id']
        );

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
    }

    public function test_unknown_api_exception_returns_sanitized_500_response(): void
    {
        $response = $this->getJson(
            '/api/v1/testing/exception-log',
            [
                'Accept' => 'application/json',
            ],
        );

        $response->assertStatus(500);

        $payload = $response->json();

        $this->assertSame(
            'INTERNAL_SERVER_ERROR',
            $payload['error']['code']
        );

        $this->assertSame(
            'Terjadi kesalahan pada server.',
            $payload['error']['message']
        );

        $this->assertNotEmpty(
            $payload['meta']['request_id']
        );

        $this->assertStringNotContainsString(
            'Database connection failed internally.',
            json_encode($payload)
        );
    }

    public function test_sensitive_request_data_is_not_written_to_api_log(): void
    {
        $response = $this->postJson(
            '/api/v1/testing/exception-log-sensitive',
            [
                'username' => 'final-verification-user',
                'password' => 'final-secret-password',
                'token' => 'final-secret-token',
                'api_key' => 'final-secret-api-key',
            ],
            [
                'Authorization' => 'Bearer final-secret-token',
                'X-API-Key' => 'final-secret-api-key',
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
            'final-verification-user',
            $contents
        );

        $this->assertStringNotContainsString(
            'final-secret-password',
            $contents
        );

        $this->assertStringNotContainsString(
            'final-secret-token',
            $contents
        );

        $this->assertStringNotContainsString(
            'final-secret-api-key',
            $contents
        );
    }
}
