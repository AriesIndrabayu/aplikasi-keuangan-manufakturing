<?php

namespace App\Http\Middleware;

use App\Exceptions\Api\BusinessException;
use App\Models\LicenseKey;
use App\Services\License\LicenseValidationService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidateLicense
{
    public function __construct(
        private LicenseValidationService $licenseValidationService,
    ) {}

    /**
     * Validate the license supplied by the request.
     */
    public function handle(
        Request $request,
        Closure $next,
    ): Response {
        /*
        |--------------------------------------------------------------------------
        | Resolve License Key
        |--------------------------------------------------------------------------
        */

        $licenseKey = $request->header('X-License-Key');

        if (
            $licenseKey === null
            || trim($licenseKey) === ''
        ) {
            throw new BusinessException(
                errorCode: 'LICENSE_REQUIRED',
                status: 401,
                message: 'License key is required.',
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Resolve License
        |--------------------------------------------------------------------------
        */

        $license = LicenseKey::query()
            ->where('key', trim($licenseKey))
            ->first();

        if ($license === null) {
            throw new BusinessException(
                errorCode: 'LICENSE_NOT_FOUND',
                status: 403,
                message: 'License key was not found.',
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Validate License
        |--------------------------------------------------------------------------
        */

        $this->licenseValidationService->validate(
            license: $license,
            domain: $request->getHost(),
            ip: $request->ip(),
        );

        /*
        |--------------------------------------------------------------------------
        | Attach Validated License
        |--------------------------------------------------------------------------
        */

        $request->attributes->set(
            'license',
            $license,
        );

        return $next($request);
    }
}
