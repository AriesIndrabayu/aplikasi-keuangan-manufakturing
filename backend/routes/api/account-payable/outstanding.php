<?php

use App\Http\Controllers\Api\V1\AccountPayable\ApOutstandingController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:api')
    ->group(function () {

        // Accounts Payable - Outstanding
        Route::get('/ap-outstanding', [
            ApOutstandingController::class,
            'index',
        ])
            ->middleware('permission:ap_outstanding.view')
            ->name('ap_outstanding.index');
    });
