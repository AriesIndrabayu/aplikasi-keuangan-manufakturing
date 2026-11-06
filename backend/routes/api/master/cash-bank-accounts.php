<?php

use App\Http\Controllers\Api\V1\Master\CashBankAccountController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Cash & Bank Account Routes
|--------------------------------------------------------------------------
|
| All routes require an authenticated API user.
| Authorization is enforced through granular permissions.
|
*/

Route::middleware('auth:api')
    ->prefix('cash-bank-accounts')
    ->name('cash_bank_accounts.')
    ->group(function () {

        Route::get('/', [CashBankAccountController::class, 'index'])
            ->middleware('permission:cash_bank_accounts.view')
            ->name('index');

        Route::get('/trashed', [CashBankAccountController::class, 'trashed'])
            ->middleware('permission:cash_bank_accounts.view')
            ->name('trashed');

        Route::get('/{cash_bank_account}', [CashBankAccountController::class, 'show'])
            ->whereNumber('cash_bank_account')
            ->middleware('permission:cash_bank_accounts.view')
            ->name('show');

        Route::post('/', [CashBankAccountController::class, 'store'])
            ->middleware('permission:cash_bank_accounts.create')
            ->name('store');

        Route::put('/{cash_bank_account}', [CashBankAccountController::class, 'update'])
            ->whereNumber('cash_bank_account')
            ->middleware('permission:cash_bank_accounts.update')
            ->name('update');

        Route::patch('/{cash_bank_account}', [CashBankAccountController::class, 'update'])
            ->whereNumber('cash_bank_account')
            ->middleware('permission:cash_bank_accounts.update')
            ->name('update.patch');

        Route::delete('/{cash_bank_account}', [CashBankAccountController::class, 'destroy'])
            ->whereNumber('cash_bank_account')
            ->middleware('permission:cash_bank_accounts.delete')
            ->name('destroy');

        Route::post('/{cash_bank_account}/restore', [CashBankAccountController::class, 'restore'])
            ->whereNumber('cash_bank_account')
            ->middleware('permission:cash_bank_accounts.restore')
            ->name('restore');

        Route::delete('/{cash_bank_account}/force', [CashBankAccountController::class, 'forceDestroy'])
            ->whereNumber('cash_bank_account')
            ->middleware('permission:cash_bank_accounts.force_delete')
            ->name('force-destroy');
    });
