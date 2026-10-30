<?php

use App\Http\Controllers\Api\V1\LicenseController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| License Management Routes
|--------------------------------------------------------------------------
|
| Routes for Developer B2B license lifecycle management.
|
| All routes are protected by the Developer B2B security middleware.
|
*/

Route::prefix('licenses')
    ->name('licenses.')
    ->middleware('developer.b2b')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Create License
        |--------------------------------------------------------------------------
        */

        Route::post(
            '/',
            [LicenseController::class, 'store']
        )->name('store');

        /*
        |--------------------------------------------------------------------------
        | Renew License
        |--------------------------------------------------------------------------
        */

        Route::post(
            '/{license}/renew',
            [LicenseController::class, 'renew']
        )->name('renew');

        /*
        |--------------------------------------------------------------------------
        | Suspend License
        |--------------------------------------------------------------------------
        */

        Route::post(
            '/{license}/suspend',
            [LicenseController::class, 'suspend']
        )->name('suspend');

        /*
        |--------------------------------------------------------------------------
        | Activate License
        |--------------------------------------------------------------------------
        */

        Route::post(
            '/{license}/activate',
            [LicenseController::class, 'activate']
        )->name('activate');

    });
