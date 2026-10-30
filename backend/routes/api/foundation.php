<?php

use App\Http\Controllers\Api\V1\Foundation\FoundationTestController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Foundation Routes
|--------------------------------------------------------------------------
|
| Routes used to verify the API foundation and licensing boundary.
|
| These routes require a valid application license but do not require
| an authenticated application account or RBAC permission.
|
*/

Route::prefix('foundation')
    ->name('foundation.')
    ->middleware('license')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Foundation Test
        |--------------------------------------------------------------------------
        */

        Route::post(
            '/test',
            [FoundationTestController::class, 'store']
        )->name('test');

    });
