
<?php

use App\Http\Controllers\Api\V1\AccountReceivable\ArOutstandingController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:api')
    ->group(function () {
        Route::get('/ar-outstanding', [
            ArOutstandingController::class,
            'index',
        ])
            ->middleware('permission:ar_invoices.view')
            ->name('ar_outstanding.index');

        Route::get('/ar-invoices/{invoice}/outstanding', [
            ArOutstandingController::class,
            'invoice',
        ])
            ->whereNumber('invoice')
            ->middleware('permission:ar_invoices.view')
            ->name('ar_invoices.outstanding');

        Route::get('/customers/{customer}/outstanding', [
            ArOutstandingController::class,
            'customer',
        ])
            ->whereNumber('customer')
            ->middleware('permission:ar_invoices.view')
            ->name('customers.outstanding');
    });
