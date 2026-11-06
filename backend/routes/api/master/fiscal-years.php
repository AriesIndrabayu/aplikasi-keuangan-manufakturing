<?php

use App\Http\Controllers\Api\V1\Master\FiscalYearController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:api')->prefix('fiscal-years')->name('fiscal-years.')->group(function () {
    Route::get('/', [FiscalYearController::class, 'index'])->middleware('permission:fiscal_years.view')->name('index');
    Route::get('/trashed', [FiscalYearController::class, 'trashed'])->middleware('permission:fiscal_years.view')->name('trashed');
    Route::get('/{fiscal_year}', [FiscalYearController::class, 'show'])->whereNumber('fiscal_year')->middleware('permission:fiscal_years.view')->name('show');
    Route::post('/', [FiscalYearController::class, 'store'])->middleware('permission:fiscal_years.create')->name('store');
    Route::put('/{fiscal_year}', [FiscalYearController::class, 'update'])->whereNumber('fiscal_year')->middleware('permission:fiscal_years.update')->name('update');
    Route::patch('/{fiscal_year}', [FiscalYearController::class, 'update'])->whereNumber('fiscal_year')->middleware('permission:fiscal_years.update')->name('update.patch');
    Route::delete('/{fiscal_year}', [FiscalYearController::class, 'destroy'])->whereNumber('fiscal_year')->middleware('permission:fiscal_years.delete')->name('destroy');
    Route::post('/{fiscal_year}/restore', [FiscalYearController::class, 'restore'])->whereNumber('fiscal_year')->middleware('permission:fiscal_years.restore')->name('restore');
    Route::delete('/{fiscal_year}/force', [FiscalYearController::class, 'forceDestroy'])->whereNumber('fiscal_year')->middleware('permission:fiscal_years.force_delete')->name('force-destroy');
});
