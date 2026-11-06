<?php

use App\Http\Controllers\Api\V1\Master\CustomerController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Customer Routes
|--------------------------------------------------------------------------
|
| All routes require an authenticated API user.
| Authorization is enforced through granular permissions.
|
*/

Route::middleware('auth:api')
    ->prefix('customers')
    ->name('customers.')
    ->group(function () {
        Route::get('/', [CustomerController::class, 'index'])
            ->middleware('permission:customers.view')
            ->name('index');

        Route::get('/trashed', [CustomerController::class, 'trashed'])
            ->middleware('permission:customers.view')
            ->name('trashed');

        Route::get('/{customer}', [CustomerController::class, 'show'])
            ->whereNumber('customer')
            ->middleware('permission:customers.view')
            ->name('show');

        Route::post('/', [CustomerController::class, 'store'])
            ->middleware('permission:customers.create')
            ->name('store');

        Route::put('/{customer}', [CustomerController::class, 'update'])
            ->whereNumber('customer')
            ->middleware('permission:customers.update')
            ->name('update');

        Route::patch('/{customer}', [CustomerController::class, 'update'])
            ->whereNumber('customer')
            ->middleware('permission:customers.update')
            ->name('update.patch');

        Route::delete('/{customer}', [CustomerController::class, 'destroy'])
            ->whereNumber('customer')
            ->middleware('permission:customers.delete')
            ->name('destroy');

        Route::post('/{customer}/restore', [CustomerController::class, 'restore'])
            ->whereNumber('customer')
            ->middleware('permission:customers.restore')
            ->name('restore');

        Route::delete('/{customer}/force', [CustomerController::class, 'forceDestroy'])
            ->whereNumber('customer')
            ->middleware('permission:customers.force_delete')
            ->name('force-destroy');
    });
