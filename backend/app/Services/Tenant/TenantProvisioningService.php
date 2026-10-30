<?php

namespace App\Services\Tenant;

use App\Models\LicenseKey;
use Illuminate\Http\Client\Response;
use RuntimeException;

class TenantProvisioningService
{
    public function __construct(
        private TenantProvisioningClient $client,
    ) {}

    /**
     * Provision a license to a Tenant Backend.
     */
    public function provision(
        LicenseKey $license,
        string $tenantUrl,
    ): Response {
        if (! $license->is_active) {
            throw new RuntimeException(
                'License is inactive.'
            );
        }

        if (
            $license->expired_date !== null
            && $license->expired_date->isPast()
        ) {
            throw new RuntimeException(
                'License has expired.'
            );
        }

        return $this->client->provision(
            $license,
            $tenantUrl,
        );
    }
}
