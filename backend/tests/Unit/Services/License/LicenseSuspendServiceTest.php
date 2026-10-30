<?php

namespace Tests\Unit\Services\License;

use App\Models\LicenseKey;
use App\Services\License\LicenseIntegrityService;
use App\Services\License\LicenseSuspendService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LicenseSuspendServiceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Create the service under test.
     */
    private function service(): LicenseSuspendService
    {
        return new LicenseSuspendService(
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
            ?? 'AJP-SUSPEND-TEST-000000001';

        $license->expired_date = $attributes['expired_date']
            ?? '2027-09-30';

        $license->type_signature = $attributes['type_signature']
            ?? 'production';

        $license->company_name = $attributes['company_name']
            ?? 'PT AJP Suspend';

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

    public function test_license_can_be_suspended(): void
    {
        $license = $this->createLicense();

        $oldKey = $license->key;
        $oldEcrt = $license->ecrt;

        $suspended = $this->service()->suspend(
            licenseId: $license->id,
        );

        $this->assertSame(
            $oldKey,
            $suspended->key,
        );

        $this->assertFalse(
            $suspended->is_active,
        );

        $this->assertSame(
            '2027-09-30',
            $suspended->expired_date->format('Y-m-d'),
        );

        $this->assertSame(
            'production',
            $suspended->type_signature,
        );

        $this->assertSame(
            'PT AJP Suspend',
            $suspended->company_name,
        );

        $this->assertNotSame(
            $oldEcrt,
            $suspended->ecrt,
        );

        $this->assertSame(
            64,
            strlen($suspended->ecrt),
        );

        $this->assertDatabaseHas(
            'license_key',
            [
                'id' => $license->id,
                'key' => $oldKey,
                'is_active' => 0,
            ],
        );

        $this->assertSame(
            $suspended->ecrt,
            app(LicenseIntegrityService::class)
                ->generate($suspended),
        );
    }
}
