<?php

use App\Http\Controllers\Api\V1\AccountPayable\ApPaymentController;
use App\Http\Controllers\Api\V1\AccountPayable\ApPaymentAllocationController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:api')->group(function () {

    // AP Payments
    Route::get('/ap-payments', [
        ApPaymentController::class,
        'index',
    ])
        ->middleware('permission:ap_payments.view')
        ->name('ap_payments.index');

    Route::post('/ap-payments', [
        ApPaymentController::class,
        'store',
    ])
        ->middleware('permission:ap_payments.create')
        ->name('ap_payments.store');

    Route::get('/ap-payments/{payment}', [
        ApPaymentController::class,
        'show',
    ])
        ->middleware('permission:ap_payments.view')
        ->name('ap_payments.show');

    Route::put('/ap-payments/{payment}', [
        ApPaymentController::class,
        'update',
    ])
        ->middleware('permission:ap_payments.update')
        ->name('ap_payments.update');

    Route::delete('/ap-payments/{payment}', [
        ApPaymentController::class,
        'destroy',
    ])
        ->middleware('permission:ap_payments.delete')
        ->name('ap_payments.destroy');

    Route::post('/ap-payments/{payment}/post', [
        ApPaymentController::class,
        'post',
    ])
        ->middleware('permission:ap_payments.post')
        ->name('ap_payments.post');

    // AP Payment Allocations
    Route::post('/ap-payments/{payment}/allocations', [
        ApPaymentAllocationController::class,
        'store',
    ])
        ->middleware('permission:ap_payments.update')
        ->name('ap_payments.allocations.store');

    Route::put('/ap-payments/{payment}/allocations/{allocation}', [
        ApPaymentAllocationController::class,
        'update',
    ])
        ->middleware('permission:ap_payments.update')
        ->name('ap_payments.allocations.update');

    Route::delete('/ap-payments/{payment}/allocations/{allocation}', [
        ApPaymentAllocationController::class,
        'destroy',
    ])
        ->middleware('permission:ap_payments.update')
        ->name('ap_payments.allocations.destroy');

});
