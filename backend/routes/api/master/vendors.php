<?php

use App\Http\Controllers\Api\V1\Master\VendorController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Vendor Routes
|--------------------------------------------------------------------------
|
| All routes require an authenticated API user.
| Authorization is enforced through granular permissions.
|
*/

Route::middleware('auth:api')
    ->prefix('vendors')
    ->name('vendors.')
    ->group(function () {
        Route::get('/', [VendorController::class, 'index'])
            ->middleware('permission:vendors.view')
            ->name('index');

        Route::get('/trashed', [VendorController::class, 'trashed'])
            ->middleware('permission:vendors.view')
            ->name('trashed');

        Route::get('/{vendor}', [VendorController::class, 'show'])
            ->whereNumber('vendor')
            ->middleware('permission:vendors.view')
            ->name('show');

        Route::post('/', [VendorController::class, 'store'])
            ->middleware('permission:vendors.create')
            ->name('store');

        Route::put('/{vendor}', [VendorController::class, 'update'])
            ->whereNumber('vendor')
            ->middleware('permission:vendors.update')
            ->name('update');

        Route::patch('/{vendor}', [VendorController::class, 'update'])
            ->whereNumber('vendor')
            ->middleware('permission:vendors.update')
            ->name('update.patch');

        Route::delete('/{vendor}', [VendorController::class, 'destroy'])
            ->whereNumber('vendor')
            ->middleware('permission:vendors.delete')
            ->name('destroy');

        Route::post('/{vendor}/restore', [VendorController::class, 'restore'])
            ->whereNumber('vendor')
            ->middleware('permission:vendors.restore')
            ->name('restore');

        Route::delete('/{vendor}/force', [VendorController::class, 'forceDestroy'])
            ->whereNumber('vendor')
            ->middleware('permission:vendors.force_delete')
            ->name('force-destroy');
    });
