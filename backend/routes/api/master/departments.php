<?php

use App\Http\Controllers\Api\V1\Master\DepartmentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Department Routes
|--------------------------------------------------------------------------
|
| All routes require an authenticated API user.
| Authorization is enforced through granular permissions.
|
*/

Route::middleware('auth:api')
    ->prefix('departments')
    ->name('departments.')
    ->group(function () {

        Route::get('/', [DepartmentController::class, 'index'])
            ->middleware('permission:departments.view')
            ->name('index');

        Route::get('/trashed', [DepartmentController::class, 'trashed'])
            ->middleware('permission:departments.view')
            ->name('trashed');

        Route::get('/{department}', [DepartmentController::class, 'show'])
            ->whereNumber('department')
            ->middleware('permission:departments.view')
            ->name('show');

        Route::post('/', [DepartmentController::class, 'store'])
            ->middleware('permission:departments.create')
            ->name('store');

        Route::put('/{department}', [DepartmentController::class, 'update'])
            ->whereNumber('department')
            ->middleware('permission:departments.update')
            ->name('update');

        Route::patch('/{department}', [DepartmentController::class, 'update'])
            ->whereNumber('department')
            ->middleware('permission:departments.update')
            ->name('update.patch');

        Route::delete('/{department}', [DepartmentController::class, 'destroy'])
            ->whereNumber('department')
            ->middleware('permission:departments.delete')
            ->name('destroy');

        Route::post('/{department}/restore', [DepartmentController::class, 'restore'])
            ->whereNumber('department')
            ->middleware('permission:departments.restore')
            ->name('restore');

        Route::delete('/{department}/force', [DepartmentController::class, 'forceDestroy'])
            ->whereNumber('department')
            ->middleware('permission:departments.force_delete')
            ->name('force-destroy');
    });
