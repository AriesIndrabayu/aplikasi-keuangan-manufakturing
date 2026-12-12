<?php

use App\Http\Controllers\Api\V1\AccountPayable\ApMonitoringController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:api')->group(function () {
    Route::get('/ap-monitoring', [ApMonitoringController::class, 'index'])
        ->middleware('permission:ap_monitoring.view')
        ->name('ap_monitoring.index');
});
