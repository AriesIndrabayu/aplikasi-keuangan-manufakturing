<?php

use App\Http\Controllers\Api\V1\Authorization\SuperAdminBootstrapController;
use App\Http\Controllers\Api\V1\Developer\DeveloperCredentialBootstrapController;
use App\Http\Controllers\Api\V1\Developer\DeveloperSeedController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Developer Routes
|--------------------------------------------------------------------------
|
| Routes related to Developer bootstrap, seed, and Developer account
| operations.
|
*/

/*
|--------------------------------------------------------------------------
| Developer Credential Bootstrap
|--------------------------------------------------------------------------
|
| Creates the initial Developer Credential.
|
| This endpoint intentionally does not require developer.signature
| because the Developer Credential does not exist yet.
|
*/

Route::prefix('developer')
    ->name('developer.')
    ->group(function () {

        Route::post(
            '/credentials/bootstrap',
            [DeveloperCredentialBootstrapController::class, 'store']
        )->name('credentials.bootstrap');

    });

/*
|--------------------------------------------------------------------------
| Developer Operations
|--------------------------------------------------------------------------
*/

Route::prefix('devel')
    ->name('devel.')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Developer Seed
        |--------------------------------------------------------------------------
        |
        | Requires a signed Developer request.
        |
        */

        Route::post(
            '/seed',
            [DeveloperSeedController::class, 'store']
        )
            ->middleware('developer.signature')
            ->name('seed');

        /*
        |--------------------------------------------------------------------------
        | Developer Account Operations
        |--------------------------------------------------------------------------
        |
        | Requires:
        | - authenticated Developer account
        | - valid application license
        |
        */

        Route::prefix('users')
            ->name('users.')
            ->middleware([
                'auth:api',
                'license',
                'developer.account',
            ])
            ->group(function () {

                Route::post(
                    '/super-admin',
                    [SuperAdminBootstrapController::class, 'store']
                )->name('super-admin.store');

                Route::delete(
                    '/super-admin/{user}',
                    [SuperAdminBootstrapController::class, 'destroy']
                )->name('super-admin.destroy');

            });

    });
