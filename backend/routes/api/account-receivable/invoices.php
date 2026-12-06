<?php

use App\Http\Controllers\Api\V1\AccountReceivable\ArInvoiceController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:api')
    ->prefix('ar-invoices')
    ->name('ar_invoices.')
    ->group(function () {
        Route::get('/', [ArInvoiceController::class, 'index'])
            ->middleware('permission:ar_invoices.view')
            ->name('index');

        Route::post('/', [ArInvoiceController::class, 'store'])
            ->middleware('permission:ar_invoices.create')
            ->name('store');

        Route::get('/{invoice}', [ArInvoiceController::class, 'show'])
            ->whereNumber('invoice')
            ->middleware('permission:ar_invoices.view')
            ->name('show');

        Route::put('/{invoice}', [ArInvoiceController::class, 'update'])
            ->whereNumber('invoice')
            ->middleware('permission:ar_invoices.update')
            ->name('update');

        Route::delete('/{invoice}', [ArInvoiceController::class, 'destroy'])
            ->whereNumber('invoice')
            ->middleware('permission:ar_invoices.delete')
            ->name('destroy');

        Route::post('/{invoice}/post', [ArInvoiceController::class, 'post'])
            ->whereNumber('invoice')
            ->middleware('permission:ar_invoices.post')
            ->name('post');
    });
