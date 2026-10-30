<?php

use App\Http\Controllers\Api\V1\TenantProvisioningController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Tenant Provisioning Routes
|--------------------------------------------------------------------------
|
| Routes for Developer B2B tenant provisioning operations.
|
| All routes are protected by the Developer B2B security middleware.
|
*/

Route::prefix('tenant')
    ->name('tenant.')
    ->middleware('developer.b2b')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Provision Tenant
        |--------------------------------------------------------------------------
        */

        Route::post(
            '/provision',
            [TenantProvisioningController::class, 'store']
        )->name('provision');

    });
