<?php

namespace Tests\Unit\Services\License;

use App\Exceptions\Api\BusinessException;
use App\Models\LicenseKey;
use App\Services\License\LicenseIntegrityService;
use App\Services\License\LicenseRenewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LicenseRenewServiceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Create the service under test.
     */
    private function service(): LicenseRenewService
    {
        return new LicenseRenewService(
            app(LicenseIntegrityService::class),
        );
    }

    /**
     * Create a valid license fixture.
     */
    private function createLicense(
        array $attributes = [],
    ): LicenseKey {
        $license = new LicenseKey;

        $license->key = $attributes['key']
            ?? 'AJP-RENEW-TEST-0000000001';

        $license->expired_date = $attributes['expired_date']
            ?? '2026-09-30';

        $license->type_signature = $attributes['type_signature']
            ?? 'production';

        $license->company_name = $attributes['company_name']
            ?? 'PT AJP Renew';

        $license->is_active = $attributes['is_active']
            ?? true;

        $license->is_trial = $attributes['is_trial']
            ?? false;

        $license->bind_domain = $attributes['bind_domain']
            ?? null;

        $license->bind_ip = $attributes['bind_ip']
            ?? null;

        $license->ecrt = app(LicenseIntegrityService::class)
            ->generate($license);

        $license->save();

        return $license;
    }

    public function test_license_can_be_renewed(): void
    {
        $license = $this->createLicense();

        $oldKey = $license->key;
        $oldEcrt = $license->ecrt;

        $renewed = $this->service()->renew(
            licenseId: $license->id,
            expiredDate: '2027-09-30',
        );

        $this->assertSame(
            $oldKey,
            $renewed->key,
        );

        $this->assertSame(
            '2027-09-30',
            $renewed->expired_date->format('Y-m-d'),
        );

        $this->assertSame(
            'production',
            $renewed->type_signature,
        );

        $this->assertSame(
            'PT AJP Renew',
            $renewed->company_name,
        );

        $this->assertTrue(
            $renewed->is_active,
        );

        $this->assertNotSame(
            $oldEcrt,
            $renewed->ecrt,
        );

        $this->assertSame(
            64,
            strlen($renewed->ecrt),
        );

        $this->assertDatabaseHas(
            'license_key',
            [
                'id' => $license->id,
                'key' => $oldKey,
                'is_active' => 1,
            ],
        );

        $this->assertSame(
            '2027-09-30',
            LicenseKey::query()
                ->findOrFail($license->id)
                ->expired_date
                ->format('Y-m-d'),
        );

        $this->assertSame(
            $renewed->ecrt,
            app(LicenseIntegrityService::class)
                ->generate($renewed),
        );
    }

    public function test_license_cannot_be_renewed_to_same_expired_date(): void
    {
        $license = $this->createLicense([
            'key' => 'AJP-RENEW-SAME-0000000001',
            'expired_date' => '2027-08-30',
            'company_name' => 'PT AJP Test',
        ]);

        $this->expectException(
            BusinessException::class,
        );

        $this->expectExceptionMessage(
            'License cannot be renewed to the same or earlier expiration date.',
        );

        $this->service()->renew(
            licenseId: $license->id,
            expiredDate: '2027-08-30',
        );
    }

    public function test_license_cannot_be_renewed_to_earlier_expired_date(): void
    {
        $license = $this->createLicense([
            'key' => 'AJP-RENEW-EARLY-0000000001',
            'expired_date' => '2027-09-30',
            'company_name' => 'PT AJP Test',
        ]);

        $this->expectException(
            BusinessException::class,
        );

        $this->expectExceptionMessage(
            'License cannot be renewed to the same or earlier expiration date.',
        );

        $this->service()->renew(
            licenseId: $license->id,
            expiredDate: '2027-09-29',
        );
    }
}
