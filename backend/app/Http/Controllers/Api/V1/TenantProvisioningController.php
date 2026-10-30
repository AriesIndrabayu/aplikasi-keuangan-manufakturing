<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\LicenseKey;
use App\Services\Tenant\TenantProvisioningService;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TenantProvisioningController extends Controller
{
    public function __construct(
        private ApiResponse $response,
        private TenantProvisioningService $provisioningService,
    ) {}

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'license_key' => [
                'required',
                'string',
                'max:50',
            ],
            'tenant_url' => [
                'required',
                'url',
                'max:255',
            ],
        ]);

        $license = LicenseKey::query()
            ->where('key', $validated['license_key'])
            ->firstOrFail();

        $tenantResponse = $this->provisioningService->provision(
            $license,
            $validated['tenant_url'],
        );

        return $this->response->success([
            'status' => 'provisioned',
            'license_key' => $license->key,
            'tenant_status' => $tenantResponse->status(),
        ]);
    }
}
