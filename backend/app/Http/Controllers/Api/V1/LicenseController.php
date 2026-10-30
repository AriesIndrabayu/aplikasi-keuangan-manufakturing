<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\License\LicenseActivateService;
use App\Services\License\LicenseGenerateService;
use App\Services\License\LicenseRenewService;
use App\Services\License\LicenseSuspendService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LicenseController extends Controller
{
    /**
     * Generate a new license.
     */
    public function store(
        Request $request,
        LicenseGenerateService $licenseGenerateService
    ): JsonResponse {
        $validated = $request->validate([
            'company_name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('license_key', 'company_name'),
            ],
            'type_signature' => [
                'required',
                'string',
                // 'max:255',
                'in:production,keuangan',
            ],
            'expired_date' => [
                'required',
                'date',
            ],
            'is_trial' => [
                'sometimes',
                'boolean',
            ],
            'bind_domain' => [
                'nullable',
                'string',
                'max:255',
            ],
            'bind_ip' => [
                'nullable',
                'string',
                'max:50',
            ],
        ]);

        $license = $licenseGenerateService->generate(
            companyName: $validated['company_name'],
            typeSignature: $validated['type_signature'],
            expiredDate: $validated['expired_date'],
            isTrial: $validated['is_trial'] ?? false,
            bindDomain: $validated['bind_domain'] ?? null,
            bindIp: $validated['bind_ip'] ?? null,
        );

        return response()->json([
            'data' => [
                'id' => $license->id,
                'key' => $license->key,
                'expired_date' => $license->expired_date?->format('Y-m-d'),
                'type_signature' => $license->type_signature,
                'company_name' => $license->company_name,
                'is_active' => $license->is_active,
                'is_trial' => $license->is_trial,
                'bind_domain' => $license->bind_domain,
                'bind_ip' => $license->bind_ip,
                'created_at' => $license->created_at?->toISOString(),
            ],
        ], 201);
    }

    /**
     * Renew an existing license.
     */
    public function renew(
        Request $request,
        int $license,
        LicenseRenewService $licenseRenewService
    ): JsonResponse {
        $validated = $request->validate([
            'expired_date' => [
                'required',
                'date',
            ],
        ]);

        $licenseKey = $licenseRenewService->renew(
            licenseId: $license,
            expiredDate: $validated['expired_date'],
        );

        return response()->json([
            'data' => [
                'id' => $licenseKey->id,
                'key' => $licenseKey->key,
                'expired_date' => $licenseKey->expired_date?->format('Y-m-d'),
                'type_signature' => $licenseKey->type_signature,
                'company_name' => $licenseKey->company_name,
                'is_active' => $licenseKey->is_active,
                'is_trial' => $licenseKey->is_trial,
                'bind_domain' => $licenseKey->bind_domain,
                'bind_ip' => $licenseKey->bind_ip,
                'created_at' => $licenseKey->created_at?->toISOString(),
            ],
        ]);
    }

    /**
     * Suspend an existing license.
     */
    public function suspend(
        int $license,
        LicenseSuspendService $licenseSuspendService
    ): JsonResponse {
        $licenseKey = $licenseSuspendService->suspend(
            licenseId: $license,
        );

        return response()->json([
            'data' => [
                'id' => $licenseKey->id,
                'key' => $licenseKey->key,
                'expired_date' => $licenseKey->expired_date?->format('Y-m-d'),
                'type_signature' => $licenseKey->type_signature,
                'company_name' => $licenseKey->company_name,
                'is_active' => $licenseKey->is_active,
                'is_trial' => $licenseKey->is_trial,
                'bind_domain' => $licenseKey->bind_domain,
                'bind_ip' => $licenseKey->bind_ip,
                'created_at' => $licenseKey->created_at?->toISOString(),
            ],
        ]);
    }

    /**
     * Activate an existing license.
     */
    public function activate(
        int $license,
        LicenseActivateService $licenseActivateService
    ): JsonResponse {
        $licenseKey = $licenseActivateService->activate(
            licenseId: $license,
        );

        return response()->json([
            'data' => [
                'id' => $licenseKey->id,
                'key' => $licenseKey->key,
                'expired_date' => $licenseKey->expired_date?->format('Y-m-d'),
                'type_signature' => $licenseKey->type_signature,
                'company_name' => $licenseKey->company_name,
                'is_active' => $licenseKey->is_active,
                'is_trial' => $licenseKey->is_trial,
                'bind_domain' => $licenseKey->bind_domain,
                'bind_ip' => $licenseKey->bind_ip,
                'created_at' => $licenseKey->created_at?->toISOString(),
            ],
        ]);
    }
}
