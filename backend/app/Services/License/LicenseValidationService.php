<?php

namespace App\Services\License;

use App\Exceptions\Api\BusinessException;
use App\Models\LicenseKey;
use Carbon\CarbonImmutable;

class LicenseValidationService
{
    public function __construct(
        private LicenseIntegrityService $licenseIntegrityService,
        private LicenseBindingService $licenseBindingService,
    ) {}

    /**
     * Validate an existing license.
     *
     * Validation covers:
     * - active status
     * - expiration date
     * - integrity value
     * - environment binding
     */
    public function validate(
        LicenseKey $license,
        ?string $domain = null,
        ?string $ip = null,
    ): void {
        /*
        |--------------------------------------------------------------------------
        | Active Status
        |--------------------------------------------------------------------------
        */

        if (! $license->is_active) {
            throw new BusinessException(
                errorCode: 'LICENSE_INACTIVE',
                status: 403,
                message: 'License is inactive.',
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Expiration
        |--------------------------------------------------------------------------
        */

        $expiredDate = CarbonImmutable::parse(
            $license->expired_date
        );

        if ($expiredDate->isPast()) {
            throw new BusinessException(
                errorCode: 'LICENSE_EXPIRED',
                status: 403,
                message: 'License has expired.',
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Integrity
        |--------------------------------------------------------------------------
        */

        if (! $this->licenseIntegrityService->verify($license)) {
            throw new BusinessException(
                errorCode: 'LICENSE_INTEGRITY_INVALID',
                status: 403,
                message: 'License integrity validation failed.',
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Binding
        |--------------------------------------------------------------------------
        */

        $this->licenseBindingService->validate(
            license: $license,
            domain: $domain,
            ip: $ip,
        );
    }
}
