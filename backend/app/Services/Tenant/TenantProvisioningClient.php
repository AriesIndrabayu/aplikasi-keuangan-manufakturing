<?php

namespace App\Services\Tenant;

use App\Models\LicenseKey;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class TenantProvisioningClient
{
    /**
     * Send license provisioning request to Tenant Backend.
     */
    public function provision(
        LicenseKey $license,
        string $tenantUrl,
    ): Response {
        return Http::acceptJson()
            ->asJson()
            ->timeout(15)
            ->post(
                rtrim($tenantUrl, '/').'/api/v1/tenant/provision',
                [
                    'license_key' => $license->key,
                    'company_name' => $license->company_name,
                    'type_signature' => $license->type_signature,
                    'expired_date' => $license->expired_date?->format('Y-m-d'),
                    'is_trial' => $license->is_trial,
                    'bind_domain' => $license->bind_domain,
                    'bind_ip' => $license->bind_ip,
                ]
            );
    }
}
