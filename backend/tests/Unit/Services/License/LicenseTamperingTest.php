<?php

namespace Tests\Unit\Services\License;

use App\Models\LicenseKey;
use App\Services\License\LicenseIntegrityService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LicenseTamperingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Create a valid license fixture with a valid ECRT.
     */
    private function createValidLicense(): LicenseKey
    {
        $license = new LicenseKey;

        $license->key = 'APT-TESTLICENSEKEY123456';
        $license->expired_date = CarbonImmutable::tomorrow()->format('Y-m-d');
        $license->type_signature = 'production';
        $license->company_name = 'PT AJP Postman Test';
        $license->is_active = true;
        $license->is_trial = false;
        $license->bind_domain = 'backend-produksi.test';
        $license->bind_ip = '127.0.0.1';

        $license->ecrt = app(LicenseIntegrityService::class)
            ->generate($license);

        return $license;
    }

    /**
     * Verify that the original license integrity is valid.
     */
    public function test_original_license_integrity_is_valid(): void
    {
        $license = $this->createValidLicense();

        $this->assertTrue(
            app(LicenseIntegrityService::class)->verify($license)
        );
    }

    /**
     * Verify that license key tampering is detected.
     */
    public function test_license_key_tampering_is_detected(): void
    {
        $license = $this->createValidLicense();

        $license->key = 'APT-TAMPEREDLICENSE123456';

        $this->assertFalse(
            app(LicenseIntegrityService::class)->verify($license)
        );
    }

    /**
     * Verify that expiration date tampering is detected.
     */
    public function test_expired_date_tampering_is_detected(): void
    {
        $license = $this->createValidLicense();

        $license->expired_date = CarbonImmutable::tomorrow()
            ->addYear()
            ->format('Y-m-d');

        $this->assertFalse(
            app(LicenseIntegrityService::class)->verify($license)
        );
    }

    /**
     * Verify that signature type tampering is detected.
     */
    public function test_type_signature_tampering_is_detected(): void
    {
        $license = $this->createValidLicense();

        $license->type_signature = 'trial';

        $this->assertFalse(
            app(LicenseIntegrityService::class)->verify($license)
        );
    }

    /**
     * Verify that company name tampering is detected.
     */
    public function test_company_name_tampering_is_detected(): void
    {
        $license = $this->createValidLicense();

        $license->company_name = 'PT Tampered Company';

        $this->assertFalse(
            app(LicenseIntegrityService::class)->verify($license)
        );
    }

    /**
     * Verify that active status tampering is detected.
     */
    public function test_active_status_tampering_is_detected(): void
    {
        $license = $this->createValidLicense();

        $license->is_active = false;

        $this->assertFalse(
            app(LicenseIntegrityService::class)->verify($license)
        );
    }

    /**
     * Verify that trial status tampering is detected.
     */
    public function test_trial_status_tampering_is_detected(): void
    {
        $license = $this->createValidLicense();

        $license->is_trial = true;

        $this->assertFalse(
            app(LicenseIntegrityService::class)->verify($license)
        );
    }

    /**
     * Verify that domain binding tampering is detected.
     */
    public function test_domain_binding_tampering_is_detected(): void
    {
        $license = $this->createValidLicense();

        $license->bind_domain = 'tampered.example.com';

        $this->assertFalse(
            app(LicenseIntegrityService::class)->verify($license)
        );
    }

    /**
     * Verify that IP binding tampering is detected.
     */
    public function test_ip_binding_tampering_is_detected(): void
    {
        $license = $this->createValidLicense();

        $license->bind_ip = '192.168.1.100';

        $this->assertFalse(
            app(LicenseIntegrityService::class)->verify($license)
        );
    }

    /**
     * Verify that manually replacing ECRT is detected.
     */
    public function test_ecrt_tampering_is_detected(): void
    {
        $license = $this->createValidLicense();

        $license->ecrt = 'tampered-ecrt-value';

        $this->assertFalse(
            app(LicenseIntegrityService::class)->verify($license)
        );
    }

    /**
     * Verify that a license with regenerated ECRT remains valid.
     */
    public function test_regenerated_ecrt_matches_current_license_state(): void
    {
        $license = $this->createValidLicense();

        $license->is_trial = true;

        app(LicenseIntegrityService::class)->refresh($license);

        $this->assertTrue(
            app(LicenseIntegrityService::class)->verify($license)
        );
    }
}
