<?php

use App\Http\Controllers\Api\V1\Bootstrap\BootstrapController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| B2B Bootstrap Routes
|--------------------------------------------------------------------------
|
| Routes for Developer B2B bootstrap operations.
|
| This route does not use application authentication (auth:api).
| Access is protected by the Developer B2B security middleware.
|
*/

Route::prefix('bootstrap')
    ->name('bootstrap.')
    ->middleware('developer.b2b')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | B2B Bootstrap
        |--------------------------------------------------------------------------
        */

        Route::post(
            '/',
            [BootstrapController::class, 'store']
        )->name('store');

    });
