<?php

use App\Http\Controllers\Api\V1\CashManagement\CashBankBalanceController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Cash Bank Balance Routes
|--------------------------------------------------------------------------
|
| All routes require an authenticated API user.
| Authorization is enforced through granular permissions.
|
*/

Route::middleware('auth:api')
    ->prefix('cash-bank-balances')
    ->name('cash_bank_balances.')
    ->group(function () {

        // Menampilkan saldo rekening Kas/Bank berdasarkan rentang tanggal.
        Route::get('/', [
            CashBankBalanceController::class,
            'index',
        ])
            ->middleware('permission:cash_bank_balances.view')
            ->name('index');

    });
