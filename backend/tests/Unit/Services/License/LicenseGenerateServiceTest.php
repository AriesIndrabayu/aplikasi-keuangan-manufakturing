<?php

namespace Tests\Unit\Services\License;

use App\Models\LicenseKey;
use App\Services\License\LicenseGenerateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LicenseGenerateServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_license_can_be_generated_and_persisted(): void
    {
        // $service = new LicenseGenerateService;
        $service = app(LicenseGenerateService::class);

        $license = $service->generate(
            companyName: 'PT AJP Test',
            typeSignature: 'production',
            expiredDate: '2027-08-30',
        );

        $this->assertInstanceOf(
            LicenseKey::class,
            $license
        );

        $this->assertNotEmpty($license->key);

        $this->assertSame(
            24,
            strlen($license->key)
        );

        $this->assertSame(
            '2027-08-30',
            $license->expired_date->format('Y-m-d')
        );

        $this->assertSame(
            'production',
            $license->type_signature
        );

        $this->assertSame(
            'PT AJP Test',
            $license->company_name
        );

        $this->assertTrue(
            $license->is_active
        );

        $this->assertFalse(
            $license->is_trial
        );

        $this->assertNull(
            $license->bind_domain
        );

        $this->assertNull(
            $license->bind_ip
        );

        $this->assertSame(
            64,
            strlen($license->ecrt)
        );

        $this->assertDatabaseHas(
            'license_key',
            [
                'key' => $license->key,
                'company_name' => 'PT AJP Test',
                'type_signature' => 'production',
                'is_active' => 1,
                'is_trial' => 0,
            ]
        );

        $this->assertSame(
            '2027-08-30',
            $license->expired_date->format('Y-m-d')
        );
    }

    public function test_generated_license_key_is_unique(): void
    {
        $service = app(LicenseGenerateService::class);

        $first = $service->generate(
            companyName: 'PT AJP One',
            typeSignature: 'production',
            expiredDate: '2027-08-30',
        );

        $second = $service->generate(
            companyName: 'PT AJP Two',
            typeSignature: 'production',
            expiredDate: '2027-08-30',
        );

        $this->assertNotSame(
            $first->key,
            $second->key
        );

        $this->assertDatabaseCount(
            'license_key',
            2
        );
    }

    public function test_trial_license_can_be_generated(): void
    {
        $service = app(LicenseGenerateService::class);

        $license = $service->generate(
            companyName: 'PT AJP Trial',
            typeSignature: 'trial',
            expiredDate: '2026-09-30',
            isTrial: true,
        );

        $this->assertTrue(
            $license->is_trial
        );

        $this->assertTrue(
            $license->is_active
        );
    }

    public function test_license_binding_information_is_persisted(): void
    {
        $service = app(LicenseGenerateService::class);

        $license = $service->generate(
            companyName: 'PT AJP Bound',
            typeSignature: 'production',
            expiredDate: '2027-08-30',
            bindDomain: 'example.com',
            bindIp: '192.168.1.100',
        );

        $this->assertSame(
            'example.com',
            $license->bind_domain
        );

        $this->assertSame(
            '192.168.1.100',
            $license->bind_ip
        );
    }
}
