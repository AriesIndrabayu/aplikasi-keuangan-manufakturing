<?php

use App\Http\Controllers\Api\V1\Master\AccountingPeriodController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:api')->prefix('accounting-periods')->name('accounting-periods.')->group(function () {
    Route::get('/', [AccountingPeriodController::class, 'index'])->middleware('permission:accounting_periods.view')->name('index');
    Route::get('/trashed', [AccountingPeriodController::class, 'trashed'])->middleware('permission:accounting_periods.view')->name('trashed');
    Route::get('/{accounting_period}', [AccountingPeriodController::class, 'show'])->whereNumber('accounting_period')->middleware('permission:accounting_periods.view')->name('show');
    Route::post('/', [AccountingPeriodController::class, 'store'])->middleware('permission:accounting_periods.create')->name('store');
    Route::put('/{accounting_period}', [AccountingPeriodController::class, 'update'])->whereNumber('accounting_period')->middleware('permission:accounting_periods.update')->name('update');
    Route::patch('/{accounting_period}', [AccountingPeriodController::class, 'update'])->whereNumber('accounting_period')->middleware('permission:accounting_periods.update')->name('update.patch');
    Route::delete('/{accounting_period}', [AccountingPeriodController::class, 'destroy'])->whereNumber('accounting_period')->middleware('permission:accounting_periods.delete')->name('destroy');
    Route::post('/{accounting_period}/restore', [AccountingPeriodController::class, 'restore'])->whereNumber('accounting_period')->middleware('permission:accounting_periods.restore')->name('restore');
    Route::delete('/{accounting_period}/force', [AccountingPeriodController::class, 'forceDestroy'])->whereNumber('accounting_period')->middleware('permission:accounting_periods.force_delete')->name('force-destroy');
});
