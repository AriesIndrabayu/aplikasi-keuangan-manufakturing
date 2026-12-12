<?php

use App\Http\Controllers\Api\V1\AccountPayable\ApBillController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:api')
    ->prefix('ap-bills')
    ->name('ap_bills.')
    ->group(function () {
        Route::get('/', [ApBillController::class, 'index'])
            ->middleware('permission:ap_bills.view')
            ->name('index');

        Route::post('/', [ApBillController::class, 'store'])
            ->middleware('permission:ap_bills.create')
            ->name('store');

        Route::get('/{bill}', [ApBillController::class, 'show'])
            ->whereNumber('bill')
            ->middleware('permission:ap_bills.view')
            ->name('show');

        Route::put('/{bill}', [ApBillController::class, 'update'])
            ->whereNumber('bill')
            ->middleware('permission:ap_bills.update')
            ->name('update');

        Route::delete('/{bill}', [ApBillController::class, 'destroy'])
            ->whereNumber('bill')
            ->middleware('permission:ap_bills.delete')
            ->name('destroy');

        Route::post('/{bill}/post', [ApBillController::class, 'post'])
            ->whereNumber('bill')
            ->middleware('permission:ap_bills.post')
            ->name('post');
    });
