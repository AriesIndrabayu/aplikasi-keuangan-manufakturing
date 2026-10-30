<?php

namespace App\Services\License;

use App\Exceptions\Api\BusinessException;
use App\Models\LicenseKey;

class LicenseBindingService
{
    /**
     * Validate license binding against the current environment.
     *
     * Binding rules:
     * - null domain = no domain restriction
     * - null IP = no IP restriction
     * - both bindings present = both must match
     */
    public function validate(
        LicenseKey $license,
        ?string $domain,
        ?string $ip,
    ): void {
        /*
        |--------------------------------------------------------------------------
        | Domain Binding
        |--------------------------------------------------------------------------
        */

        if (
            $license->bind_domain !== null
            && ! $this->domainMatches(
                $license->bind_domain,
                $domain,
            )
        ) {
            throw new BusinessException(
                errorCode: 'LICENSE_BINDING_INVALID',
                status: 403,
                message: 'License domain binding validation failed.',
            );
        }

        /*
        |--------------------------------------------------------------------------
        | IP Binding
        |--------------------------------------------------------------------------
        */

        if (
            $license->bind_ip !== null
            && $license->bind_ip !== $ip
        ) {
            throw new BusinessException(
                errorCode: 'LICENSE_BINDING_INVALID',
                status: 403,
                message: 'License IP binding validation failed.',
            );
        }
    }

    /**
     * Compare configured license domain with current domain.
     */
    private function domainMatches(
        string $boundDomain,
        ?string $currentDomain,
    ): bool {
        if ($currentDomain === null) {
            return false;
        }

        return strtolower(
            rtrim($boundDomain, '.')
        ) === strtolower(
            rtrim($currentDomain, '.')
        );
    }
}
