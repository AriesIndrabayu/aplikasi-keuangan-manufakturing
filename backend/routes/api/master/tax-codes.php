<?php

use App\Http\Controllers\Api\V1\Master\TaxCodeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Tax Code Routes
|--------------------------------------------------------------------------
|
| All routes require an authenticated API user.
| Authorization is enforced through granular permissions.
|
*/

Route::middleware('auth:api')
    ->prefix('tax-codes')
    ->name('tax_codes.')
    ->group(function () {
        Route::get('/', [TaxCodeController::class, 'index'])
            ->middleware('permission:tax_codes.view')
            ->name('index');

        Route::get('/trashed', [TaxCodeController::class, 'trashed'])
            ->middleware('permission:tax_codes.view')
            ->name('trashed');

        Route::get('/{tax_code}', [TaxCodeController::class, 'show'])
            ->whereNumber('tax_code')
            ->middleware('permission:tax_codes.view')
            ->name('show');

        Route::post('/', [TaxCodeController::class, 'store'])
            ->middleware('permission:tax_codes.create')
            ->name('store');

        Route::put('/{tax_code}', [TaxCodeController::class, 'update'])
            ->whereNumber('tax_code')
            ->middleware('permission:tax_codes.update')
            ->name('update');

        Route::patch('/{tax_code}', [TaxCodeController::class, 'update'])
            ->whereNumber('tax_code')
            ->middleware('permission:tax_codes.update')
            ->name('update.patch');

        Route::delete('/{tax_code}', [TaxCodeController::class, 'destroy'])
            ->whereNumber('tax_code')
            ->middleware('permission:tax_codes.delete')
            ->name('destroy');

        Route::post('/{tax_code}/restore', [TaxCodeController::class, 'restore'])
            ->whereNumber('tax_code')
            ->middleware('permission:tax_codes.restore')
            ->name('restore');

        Route::delete('/{tax_code}/force', [TaxCodeController::class, 'forceDestroy'])
            ->whereNumber('tax_code')
            ->middleware('permission:tax_codes.force_delete')
            ->name('force-destroy');
    });
