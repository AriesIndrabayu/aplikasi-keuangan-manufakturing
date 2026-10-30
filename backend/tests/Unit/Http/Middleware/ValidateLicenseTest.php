<?php

namespace Tests\Unit\Http\Middleware;

use App\Exceptions\Api\BusinessException;
use App\Http\Middleware\ValidateLicense;
use App\Models\LicenseKey;
use App\Services\License\LicenseIntegrityService;
use App\Services\License\LicenseValidationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class ValidateLicenseTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Create the middleware under test.
     */
    private function middleware(): ValidateLicense
    {
        return new ValidateLicense(
            app(LicenseValidationService::class),
        );
    }

    /**
     * Create a valid license fixture.
     */
    private function createValidLicense(
        array $attributes = [],
    ): LicenseKey {
        $license = new LicenseKey;

        $license->key = $attributes['key'] ?? 'APT-TESTLICENSEKEY123456';
        $license->expired_date = $attributes['expired_date']
            ?? Carbon::tomorrow()->format('Y-m-d');
        $license->type_signature = $attributes['type_signature']
            ?? 'production';
        $license->company_name = $attributes['company_name']
            ?? 'PT AJP Postman Test';
        $license->is_active = $attributes['is_active'] ?? true;
        $license->is_trial = $attributes['is_trial'] ?? false;
        $license->bind_domain = $attributes['bind_domain'] ?? null;
        $license->bind_ip = $attributes['bind_ip'] ?? null;

        $license->ecrt = app(LicenseIntegrityService::class)
            ->generate($license);

        return $license;
    }

    /**
     * Create a request with the license header.
     */
    private function request(
        ?string $licenseKey = null,
        string $host = 'backend-produksi.test',
        string $ip = '127.0.0.1',
    ): Request {
        $request = Request::create(
            '/api/v1/test',
            'GET',
        );

        $request->headers->set(
            'Host',
            $host,
        );

        if ($licenseKey !== null) {
            $request->headers->set(
                'X-License-Key',
                $licenseKey,
            );
        }

        $request->server->set(
            'REMOTE_ADDR',
            $ip,
        );

        return $request;
    }

    /**
     * Test middleware allows a valid license.
     */
    public function test_valid_license_passes_validation(): void
    {
        $license = $this->createValidLicense();

        $license->save();

        $request = $this->request(
            licenseKey: $license->key,
        );

        $nextCalled = false;

        $response = $this->middleware()->handle(
            $request,
            function (Request $request) use (&$nextCalled): Response {
                $nextCalled = true;

                $this->assertSame(
                    $request->attributes->get('license')?->key,
                    'APT-TESTLICENSEKEY123456',
                );

                return response()->noContent();
            },
        );

        $this->assertTrue($nextCalled);
        $this->assertSame(204, $response->getStatusCode());
    }

    /**
     * Test missing license header.
     */
    public function test_missing_license_key_is_rejected(): void
    {
        $request = $this->request();

        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('License key is required.');

        $this->middleware()->handle(
            $request,
            fn () => response()->noContent(),
        );
    }

    /**
     * Test empty license header.
     */
    public function test_empty_license_key_is_rejected(): void
    {
        $request = $this->request();

        $request->headers->set(
            'X-License-Key',
            '   ',
        );

        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('License key is required.');

        $this->middleware()->handle(
            $request,
            fn () => response()->noContent(),
        );
    }

    /**
     * Test unknown license key.
     */
    public function test_unknown_license_key_is_rejected(): void
    {
        $request = $this->request(
            licenseKey: 'APT-NOTFOUND123456789',
        );

        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('License key was not found.');

        $this->middleware()->handle(
            $request,
            fn () => response()->noContent(),
        );
    }

    /**
     * Test inactive license.
     */
    public function test_inactive_license_is_rejected(): void
    {
        $license = $this->createValidLicense([
            'is_active' => false,
        ]);

        $license->save();

        $request = $this->request(
            licenseKey: $license->key,
        );

        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('License is inactive.');

        $this->middleware()->handle(
            $request,
            fn () => response()->noContent(),
        );
    }

    /**
     * Test expired license.
     */
    public function test_expired_license_is_rejected(): void
    {
        $license = $this->createValidLicense([
            'expired_date' => Carbon::yesterday()->format('Y-m-d'),
        ]);

        $license->save();

        $request = $this->request(
            licenseKey: $license->key,
        );

        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('License has expired.');

        $this->middleware()->handle(
            $request,
            fn () => response()->noContent(),
        );
    }

    /**
     * Test invalid integrity.
     */
    public function test_invalid_integrity_is_rejected(): void
    {
        $license = $this->createValidLicense();

        $license->ecrt = 'invalid-integrity';
        $license->save();

        $request = $this->request(
            licenseKey: $license->key,
        );

        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage(
            'License integrity validation failed.',
        );

        $this->middleware()->handle(
            $request,
            fn () => response()->noContent(),
        );
    }

    /**
     * Test invalid domain binding.
     */
    public function test_invalid_domain_binding_is_rejected(): void
    {
        $license = $this->createValidLicense([
            'bind_domain' => 'production.example.com',
        ]);

        $license->save();

        $request = $this->request(
            licenseKey: $license->key,
            host: 'backend-produksi.test',
        );

        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage(
            'License domain binding validation failed.',
        );

        $this->middleware()->handle(
            $request,
            fn () => response()->noContent(),
        );
    }

    /**
     * Test invalid IP binding.
     */
    public function test_invalid_ip_binding_is_rejected(): void
    {
        $license = $this->createValidLicense([
            'bind_ip' => '192.168.1.100',
        ]);

        $license->save();

        $request = $this->request(
            licenseKey: $license->key,
            ip: '127.0.0.1',
        );

        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage(
            'License IP binding validation failed.',
        );

        $this->middleware()->handle(
            $request,
            fn () => response()->noContent(),
        );
    }
}
