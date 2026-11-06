<?php

use App\Http\Controllers\Api\V1\Master\AccountController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Chart of Accounts Routes
|--------------------------------------------------------------------------
|
| All routes require an authenticated API user.
| Authorization is enforced through granular permissions.
|
*/

Route::middleware('auth:api')
    ->prefix('accounts')
    ->name('accounts.')
    ->group(function () {

        Route::get('/', [AccountController::class, 'index'])
            ->middleware('permission:accounts.view')
            ->name('index');

        Route::get('/trashed', [AccountController::class, 'trashed'])
            ->middleware('permission:accounts.view')
            ->name('trashed');

        Route::get('/{account}', [AccountController::class, 'show'])
            ->whereNumber('account')
            ->middleware('permission:accounts.view')
            ->name('show');

        Route::post('/', [AccountController::class, 'store'])
            ->middleware('permission:accounts.create')
            ->name('store');

        Route::put('/{account}', [AccountController::class, 'update'])
            ->whereNumber('account')
            ->middleware('permission:accounts.update')
            ->name('update');

        Route::patch('/{account}', [AccountController::class, 'update'])
            ->whereNumber('account')
            ->middleware('permission:accounts.update')
            ->name('update.patch');

        Route::delete('/{account}', [AccountController::class, 'destroy'])
            ->whereNumber('account')
            ->middleware('permission:accounts.delete')
            ->name('destroy');

        Route::post('/{account}/restore', [AccountController::class, 'restore'])
            ->whereNumber('account')
            ->middleware('permission:accounts.restore')
            ->name('restore');

        Route::delete('/{account}/force', [AccountController::class, 'forceDestroy'])
            ->whereNumber('account')
            ->middleware('permission:accounts.force_delete')
            ->name('force-destroy');
    });
