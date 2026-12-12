<?php

use App\Http\Controllers\Api\V1\AccountPayable\ApAgingController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:api')
    ->group(function () {

        // Accounts Payable - Aging
        Route::get('/ap-aging', [
            ApAgingController::class,
            'index',
        ])
            ->middleware('permission:ap_aging.view')
            ->name('ap_aging.index');

        Route::get('/vendors/{vendor}/aging', [
            ApAgingController::class,
            'vendor',
        ])
            ->whereNumber('vendor')
            ->middleware('permission:ap_aging.view')
            ->name('ap_aging.vendor');
    });
