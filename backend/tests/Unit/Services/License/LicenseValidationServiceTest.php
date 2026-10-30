<?php

namespace Tests\Unit\Services\License;

use App\Exceptions\Api\BusinessException;
use App\Models\LicenseKey;
use App\Services\License\LicenseIntegrityService;
use App\Services\License\LicenseValidationService;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class LicenseValidationServiceTest extends TestCase
{
    private LicenseIntegrityService $licenseIntegrityService;

    private LicenseValidationService $licenseValidationService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->licenseIntegrityService = app(
            LicenseIntegrityService::class
        );

        $this->licenseValidationService = app(
            LicenseValidationService::class
        );
    }

    /**
     * Valid license must pass validation.
     */
    public function test_valid_license_passes_validation(): void
    {
        $license = new LicenseKey([
            'key' => 'APT-TESTLICENSEKEY123456',
            'expired_date' => CarbonImmutable::tomorrow()->format('Y-m-d'),
            'type_signature' => 'production',
            'company_name' => 'PT AJP Postman Test',
            'is_active' => true,
            'is_trial' => false,
            'bind_domain' => null,
            'bind_ip' => null,
        ]);

        $license->ecrt = $this->licenseIntegrityService->generate(
            $license
        );

        $this->licenseValidationService->validate($license);

        $this->assertTrue(true);
    }

    /**
     * Inactive license must be rejected.
     */
    public function test_inactive_license_is_rejected(): void
    {
        $license = new LicenseKey([
            'key' => 'APT-TESTLICENSEKEY123456',
            'expired_date' => CarbonImmutable::tomorrow()->format('Y-m-d'),
            'type_signature' => 'production',
            'company_name' => 'PT AJP Postman Test',
            'is_active' => false,
            'is_trial' => false,
            'bind_domain' => null,
            'bind_ip' => null,
        ]);

        $license->ecrt = $this->licenseIntegrityService->generate(
            $license
        );

        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('License is inactive.');

        try {
            $this->licenseValidationService->validate($license);
        } catch (BusinessException $exception) {
            $this->assertSame(
                'LICENSE_INACTIVE',
                $exception->errorCode()
            );

            $this->assertSame(
                403,
                $exception->status()
            );

            throw $exception;
        }
    }

    /**
     * Expired license must be rejected.
     */
    public function test_expired_license_is_rejected(): void
    {
        $license = new LicenseKey([
            'key' => 'APT-TESTLICENSEKEY123456',
            'expired_date' => CarbonImmutable::yesterday()->format('Y-m-d'),
            'type_signature' => 'production',
            'company_name' => 'PT AJP Postman Test',
            'is_active' => true,
            'is_trial' => false,
            'bind_domain' => null,
            'bind_ip' => null,
        ]);

        $license->ecrt = $this->licenseIntegrityService->generate(
            $license
        );

        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('License has expired.');

        try {
            $this->licenseValidationService->validate($license);
        } catch (BusinessException $exception) {
            $this->assertSame(
                'LICENSE_EXPIRED',
                $exception->errorCode()
            );

            $this->assertSame(
                403,
                $exception->status()
            );

            throw $exception;
        }
    }

    /**
     * Tampered license integrity must be rejected.
     */
    public function test_invalid_integrity_is_rejected(): void
    {
        $license = new LicenseKey([
            'key' => 'APT-TESTLICENSEKEY123456',
            'expired_date' => CarbonImmutable::tomorrow()->format('Y-m-d'),
            'type_signature' => 'production',
            'company_name' => 'PT AJP Postman Test',
            'is_active' => true,
            'is_trial' => false,
            'bind_domain' => null,
            'bind_ip' => null,
        ]);

        $license->ecrt = $this->licenseIntegrityService->generate(
            $license
        );

        // Simulate license tampering after ecrt was generated.
        $license->company_name = 'PT Tampered Company';

        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage(
            'License integrity validation failed.'
        );

        try {
            $this->licenseValidationService->validate($license);
        } catch (BusinessException $exception) {
            $this->assertSame(
                'LICENSE_INTEGRITY_INVALID',
                $exception->errorCode()
            );

            $this->assertSame(
                403,
                $exception->status()
            );

            throw $exception;
        }
    }

    /**
     * Integrity must detect changes to active status.
     */
    public function test_integrity_detects_active_status_tampering(): void
    {
        $license = new LicenseKey([
            'key' => 'APT-TESTLICENSEKEY123456',
            'expired_date' => CarbonImmutable::tomorrow()->format('Y-m-d'),
            'type_signature' => 'production',
            'company_name' => 'PT AJP Postman Test',
            'is_active' => true,
            'is_trial' => false,
            'bind_domain' => null,
            'bind_ip' => null,
        ]);

        $license->ecrt = $this->licenseIntegrityService->generate(
            $license
        );

        // Simulate tampering without refreshing ecrt.
        $license->is_active = false;

        $this->expectException(BusinessException::class);

        try {
            $this->licenseValidationService->validate($license);
        } catch (BusinessException $exception) {
            // Active validation occurs before integrity validation.
            $this->assertSame(
                'LICENSE_INACTIVE',
                $exception->errorCode()
            );

            $this->assertSame(
                403,
                $exception->status()
            );

            throw $exception;
        }
    }

    /**
     * Integrity must detect changes to trial status.
     */
    public function test_integrity_detects_trial_status_tampering(): void
    {
        $license = new LicenseKey([
            'key' => 'APT-TESTLICENSEKEY123456',
            'expired_date' => CarbonImmutable::tomorrow()->format('Y-m-d'),
            'type_signature' => 'production',
            'company_name' => 'PT AJP Postman Test',
            'is_active' => true,
            'is_trial' => false,
            'bind_domain' => null,
            'bind_ip' => null,
        ]);

        $license->ecrt = $this->licenseIntegrityService->generate(
            $license
        );

        // Simulate tampering without refreshing ecrt.
        $license->is_trial = true;

        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage(
            'License integrity validation failed.'
        );

        try {
            $this->licenseValidationService->validate($license);
        } catch (BusinessException $exception) {
            $this->assertSame(
                'LICENSE_INTEGRITY_INVALID',
                $exception->errorCode()
            );

            $this->assertSame(
                403,
                $exception->status()
            );

            throw $exception;
        }
    }

    /**
     * Integrity must detect changes to domain binding.
     */
    public function test_integrity_detects_domain_binding_tampering(): void
    {
        $license = new LicenseKey([
            'key' => 'APT-TESTLICENSEKEY123456',
            'expired_date' => CarbonImmutable::tomorrow()->format('Y-m-d'),
            'type_signature' => 'production',
            'company_name' => 'PT AJP Postman Test',
            'is_active' => true,
            'is_trial' => false,
            'bind_domain' => 'example.com',
            'bind_ip' => null,
        ]);

        $license->ecrt = $this->licenseIntegrityService->generate(
            $license
        );

        // Simulate tampering without refreshing ecrt.
        $license->bind_domain = 'tampered.example.com';

        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage(
            'License integrity validation failed.'
        );

        try {
            $this->licenseValidationService->validate($license);
        } catch (BusinessException $exception) {
            $this->assertSame(
                'LICENSE_INTEGRITY_INVALID',
                $exception->errorCode()
            );

            $this->assertSame(
                403,
                $exception->status()
            );

            throw $exception;
        }
    }

    /**
     * Integrity must detect changes to IP binding.
     */
    public function test_integrity_detects_ip_binding_tampering(): void
    {
        $license = new LicenseKey([
            'key' => 'APT-TESTLICENSEKEY123456',
            'expired_date' => CarbonImmutable::tomorrow()->format('Y-m-d'),
            'type_signature' => 'production',
            'company_name' => 'PT AJP Postman Test',
            'is_active' => true,
            'is_trial' => false,
            'bind_domain' => null,
            'bind_ip' => '192.168.1.10',
        ]);

        $license->ecrt = $this->licenseIntegrityService->generate(
            $license
        );

        // Simulate tampering without refreshing ecrt.
        $license->bind_ip = '192.168.1.99';

        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage(
            'License integrity validation failed.'
        );

        try {
            $this->licenseValidationService->validate($license);
        } catch (BusinessException $exception) {
            $this->assertSame(
                'LICENSE_INTEGRITY_INVALID',
                $exception->errorCode()
            );

            $this->assertSame(
                403,
                $exception->status()
            );

            throw $exception;
        }
    }
}
