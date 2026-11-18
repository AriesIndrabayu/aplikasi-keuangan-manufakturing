<?php

use App\Http\Controllers\Api\V1\CashManagement\CashBankTransactionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Cash Bank Transaction Routes
|--------------------------------------------------------------------------
|
| All routes require an authenticated API user.
| Authorization is enforced through granular permissions.
|
*/

Route::middleware('auth:api')
    ->prefix('cash-bank-transactions')
    ->name('cash_bank_transactions.')
    ->group(function () {

        Route::get('/', [CashBankTransactionController::class, 'index'])
            ->middleware('permission:cash_bank_transactions.view')
            ->name('index');

        Route::get('/trashed', [
            CashBankTransactionController::class,
            'trashed',
        ])
            ->middleware('permission:cash_bank_transactions.view')
            ->name('trashed');

        Route::get('/{cash_bank_transaction}', [CashBankTransactionController::class, 'show'])
            ->whereNumber('cash_bank_transaction')
            ->middleware('permission:cash_bank_transactions.view')
            ->name('show');

        Route::post('/', [CashBankTransactionController::class, 'store'])
            ->middleware('permission:cash_bank_transactions.create')
            ->name('store');

        Route::put('/{cash_bank_transaction}', [CashBankTransactionController::class, 'update'])
            ->whereNumber('cash_bank_transaction')
            ->middleware('permission:cash_bank_transactions.update')
            ->name('update');

        Route::delete('/{cash_bank_transaction}', [CashBankTransactionController::class, 'destroy'])
            ->whereNumber('cash_bank_transaction')
            ->middleware('permission:cash_bank_transactions.delete')
            ->name('destroy');

        // Restore transaksi yang sudah di-soft-delete.
        Route::post('/{id}/restore', [
            CashBankTransactionController::class,
            'restore',
        ])->middleware('permission:cash_bank_transactions.restore')
            ->name('restore');

        // Force delete transaksi draft yang sudah di-soft-delete.
        Route::delete('/{id}/force', [
            CashBankTransactionController::class,
            'forceDelete',
        ])->middleware('permission:cash_bank_transactions.force_delete')
            ->name('force_delete');

        // Posting transaksi Cash Bank.
        Route::post('/{cash_bank_transaction}/post', [
            CashBankTransactionController::class,
            'post',
        ])
            ->whereNumber('cash_bank_transaction')
            ->middleware('permission:cash_bank_transactions.post')
            ->name('post');

        // Reversal transaksi Cash Bank.
        Route::post('/{cash_bank_transaction}/reverse', [
            CashBankTransactionController::class,
            'reverse',
        ])
            ->whereNumber('cash_bank_transaction')
            ->middleware('permission:cash_bank_transactions.reverse')
            ->name('reverse');
    });
