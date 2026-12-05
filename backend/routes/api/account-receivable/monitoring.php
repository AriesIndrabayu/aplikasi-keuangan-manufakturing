<?php

use App\Http\Controllers\Api\V1\AccountReceivable\ArMonitoringController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:api')->group(function () {

    Route::get('/ar-monitoring', [
        ArMonitoringController::class,
        'index',
    ])->middleware('permission:ar_invoices.view');

    Route::get('/customers/{customer}/monitoring', [
        ArMonitoringController::class,
        'customer',
    ])->middleware('permission:ar_invoices.view');

});
