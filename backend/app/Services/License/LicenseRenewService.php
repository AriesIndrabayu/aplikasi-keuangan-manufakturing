<?php

namespace App\Services\License;

use App\Exceptions\Api\BusinessException;
use App\Models\LicenseKey;
// use InvalidArgumentException;
use Carbon\CarbonImmutable;

class LicenseRenewService
{
    /**
     * Renew an existing license.
     *
     * The existing license key is preserved.
     * Only the expiration date and integrity value are updated.
     */
    public function __construct(
        private LicenseIntegrityService $licenseIntegrityService,
    ) {}

    public function renew(
        int $licenseId,
        string $expiredDate,
    ): LicenseKey {
        $license = LicenseKey::query()
            ->findOrFail($licenseId);

        $newExpiredDate = CarbonImmutable::parse($expiredDate);

        $currentExpiredDate = CarbonImmutable::parse(
            $license->expired_date
        );

        if ($newExpiredDate->lessThanOrEqualTo($currentExpiredDate)) {
            throw new BusinessException(
                errorCode: 'LICENSE_RENEWAL_INVALID',
                status: 422,
                message: 'License cannot be renewed to the same or earlier expiration date.',
            );
        }
        $license->expired_date = $newExpiredDate->format('Y-m-d');

        return $this->licenseIntegrityService->refresh($license);
    }
}
