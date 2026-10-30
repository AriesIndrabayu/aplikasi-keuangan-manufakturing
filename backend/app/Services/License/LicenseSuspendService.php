<?php

namespace App\Services\License;

use App\Models\LicenseKey;

class LicenseSuspendService
{
    /**
     * Suspend an existing license.
     *
     * The license record and key are preserved.
     * Only the active status is changed.
     */
    public function __construct(
        private LicenseIntegrityService $licenseIntegrityService,
    ) {}

    public function suspend(
        int $licenseId,
    ): LicenseKey {
        $license = LicenseKey::query()
            ->findOrFail($licenseId);

        $license->is_active = false;

        return $this->licenseIntegrityService->refresh($license);
    }
}
