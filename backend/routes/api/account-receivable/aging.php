<?php

use App\Http\Controllers\Api\V1\AccountReceivable\ArAgingController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:api')->group(function () {

    Route::get('/ar-aging', [
        ArAgingController::class,
        'index',
    ])->middleware('permission:ar_invoices.view');

    Route::get('/customers/{customer}/aging', [
        ArAgingController::class,
        'customer',
    ])->middleware('permission:ar_invoices.view');

});
