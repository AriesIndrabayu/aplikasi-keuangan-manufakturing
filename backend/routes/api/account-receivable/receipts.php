<?php

use App\Http\Controllers\Api\V1\AccountReceivable\ArReceiptController;
use App\Http\Controllers\Api\V1\AccountReceivable\ArReceiptAllocationController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:api')
    ->prefix('ar-receipts')
    ->name('ar_receipts.')
    ->group(function () {
        Route::get('/', [ArReceiptController::class, 'index'])
            ->middleware('permission:ar_receipts.view')
            ->name('index');

        Route::get('/{receipt}', [ArReceiptController::class, 'show'])
            ->whereNumber('receipt')
            ->middleware('permission:ar_receipts.view')
            ->name('show');

        Route::post('/', [ArReceiptController::class, 'store'])
            ->middleware('permission:ar_receipts.create')
            ->name('store');

        Route::put('/{receipt}', [ArReceiptController::class, 'update'])
            ->whereNumber('receipt')
            ->middleware('permission:ar_receipts.update')
            ->name('update');

        Route::patch('/{receipt}', [ArReceiptController::class, 'update'])
            ->whereNumber('receipt')
            ->middleware('permission:ar_receipts.update')
            ->name('update.patch');

        Route::delete('/{receipt}', [ArReceiptController::class, 'destroy'])
            ->whereNumber('receipt')
            ->middleware('permission:ar_receipts.delete')
            ->name('destroy');

        Route::post('/{receipt}/post', [ArReceiptController::class, 'post'])
            ->whereNumber('receipt')
            ->middleware('permission:ar_receipts.post')
            ->name('post');


        // receipt allocations
                Route::post('/{receipt}/allocations', [
            ArReceiptAllocationController::class,
            'store',
        ])
            ->whereNumber('receipt')
            ->middleware('permission:ar_receipts.update')
            ->name('allocations.store');

        Route::put('/{receipt}/allocations/{allocation}', [
            ArReceiptAllocationController::class,
            'update',
        ])
            ->whereNumber('receipt')
            ->whereNumber('allocation')
            ->middleware('permission:ar_receipts.update')
            ->name('allocations.update');

        Route::patch('/{receipt}/allocations/{allocation}', [
            ArReceiptAllocationController::class,
            'update',
        ])
            ->whereNumber('receipt')
            ->whereNumber('allocation')
            ->middleware('permission:ar_receipts.update')
            ->name('allocations.update.patch');

        Route::delete('/{receipt}/allocations/{allocation}', [
            ArReceiptAllocationController::class,
            'destroy',
        ])
            ->whereNumber('receipt')
            ->whereNumber('allocation')
            ->middleware('permission:ar_receipts.update')
            ->name('allocations.destroy');
    });
