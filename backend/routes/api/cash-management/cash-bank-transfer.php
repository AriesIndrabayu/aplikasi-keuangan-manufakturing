
<?php

use App\Http\Controllers\Api\V1\CashManagement\CashBankTransferController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Cash Bank Transfer Routes
|--------------------------------------------------------------------------
|
| All routes require an authenticated API user.
| Authorization is enforced through granular permissions.
|
*/

Route::middleware('auth:api')
    ->prefix('cash-bank-transfers')
    ->name('cash_bank_transfers.')
    ->group(function () {

        // Menampilkan daftar transfer yang sudah dihapus.
        // Harus diletakkan sebelum route parameter.
        Route::get('/trashed', [
            CashBankTransferController::class,
            'trashed',
        ])
            ->middleware('permission:cash_bank_transfers.view')
            ->name('trashed');

        // Menampilkan daftar Cash Bank Transfer.
        Route::get('/', [
            CashBankTransferController::class,
            'index',
        ])
            ->middleware('permission:cash_bank_transfers.view')
            ->name('index');

        // Menampilkan detail Cash Bank Transfer.
        Route::get('/{cash_bank_transfer}', [
            CashBankTransferController::class,
            'show',
        ])
            ->whereNumber('cash_bank_transfer')
            ->middleware('permission:cash_bank_transfers.view')
            ->name('show');

        // Menyimpan Cash Bank Transfer.
        Route::post('/', [
            CashBankTransferController::class,
            'store',
        ])
            ->middleware('permission:cash_bank_transfers.create')
            ->name('store');

        // Memperbarui Cash Bank Transfer draft.
        Route::put('/{cash_bank_transfer}', [
            CashBankTransferController::class,
            'update',
        ])
            ->whereNumber('cash_bank_transfer')
            ->middleware('permission:cash_bank_transfers.update')
            ->name('update');

        // Soft delete Cash Bank Transfer draft.
        Route::delete('/{cash_bank_transfer}', [
            CashBankTransferController::class,
            'destroy',
        ])
            ->whereNumber('cash_bank_transfer')
            ->middleware('permission:cash_bank_transfers.delete')
            ->name('destroy');

        // Restore Cash Bank Transfer yang sudah di-soft-delete.
        Route::post('/{id}/restore', [
            CashBankTransferController::class,
            'restore',
        ])
            ->whereNumber('id')
            ->middleware('permission:cash_bank_transfers.restore')
            ->name('restore');

        // Force delete Cash Bank Transfer yang sudah di-soft-delete.
        Route::delete('/{id}/force', [
            CashBankTransferController::class,
            'forceDelete',
        ])
            ->whereNumber('id')
            ->middleware('permission:cash_bank_transfers.force_delete')
            ->name('force_delete');

        // Posting Cash Bank Transfer ke General Ledger.
        Route::post('/{cash_bank_transfer}/post', [
            CashBankTransferController::class,
            'post',
        ])
            ->whereNumber('cash_bank_transfer')
            ->middleware('permission:cash_bank_transfers.post')
            ->name('post');

        // Reversal Cash Bank Transfer.
        Route::post('/{cash_bank_transfer}/reverse', [
            CashBankTransferController::class,
            'reverse',
        ])
            ->whereNumber('cash_bank_transfer')
            ->middleware('permission:cash_bank_transfers.reverse')
            ->name('reverse');
    });
