<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\GeneralLedger\GeneralLedgerController;
use App\Http\Controllers\Api\V1\GeneralLedger\TrialBalanceController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:api')
    ->prefix('general-ledger')
    ->name('general_ledger.')
    ->group(function () {
        // Menampilkan daftar akun buku besar
        Route::get('/accounts', [GeneralLedgerController::class, 'index'])
            ->middleware('permission:general_ledger.view')
            ->name('accounts.index');

        // Menampilkan ringkasan saldo akun
        Route::get('/accounts/{account}/summary', [GeneralLedgerController::class, 'summary'])
            ->whereNumber('account')
            ->middleware('permission:general_ledger.view')
            ->name('accounts.summary');

        // Menampilkan transaksi dan saldo berjalan akun
        Route::get('/accounts/{account}/transactions', [GeneralLedgerController::class, 'transactions'])
            ->whereNumber('account')
            ->middleware('permission:general_ledger.view')
            ->name('accounts.transactions');

        // Menampilkan laporan neraca saldo
        Route::get('/trial-balance', [TrialBalanceController::class, 'index'])
            ->middleware('permission:general_ledger.view')
            ->name('trial_balance.index');
    });
