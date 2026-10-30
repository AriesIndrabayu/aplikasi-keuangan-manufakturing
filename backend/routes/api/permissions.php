<?php

use App\Http\Controllers\Api\V1\Permission\PermissionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Permission Management Routes
|--------------------------------------------------------------------------
|
| Routes for permission management including CRUD, soft-delete recovery,
| and permanent deletion.
|
| All routes require an authenticated API user.
| Authorization is enforced through granular permissions.
|
*/

Route::middleware('auth:api')
    ->prefix('permissions')
    ->name('permissions.')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Permission View
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/',
            [PermissionController::class, 'index']
        )
            ->middleware('permission:permissions.view')
            ->name('index');

        /*
        |--------------------------------------------------------------------------
        | Trashed Permissions
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/trashed',
            [PermissionController::class, 'trashed']
        )
            ->middleware('permission:permissions.view')
            ->name('trashed');

        Route::get(
            '/{permission}',
            [PermissionController::class, 'show']
        )
            ->middleware('permission:permissions.view')
            ->name('show');

        /*
        |--------------------------------------------------------------------------
        | Permission Create
        |--------------------------------------------------------------------------
        */

        Route::post(
            '/',
            [PermissionController::class, 'store']
        )
            ->middleware('permission:permissions.create')
            ->name('store');

        /*
        |--------------------------------------------------------------------------
        | Permission Update
        |--------------------------------------------------------------------------
        */

        Route::put(
            '/{permission}',
            [PermissionController::class, 'update']
        )
            ->middleware('permission:permissions.update')
            ->name('update');

        Route::patch(
            '/{permission}',
            [PermissionController::class, 'update']
        )
            ->middleware('permission:permissions.update')
            ->name('update.patch');

        /*
        |--------------------------------------------------------------------------
        | Permission Soft Delete
        |--------------------------------------------------------------------------
        */

        Route::delete(
            '/{permission}',
            [PermissionController::class, 'destroy']
        )
            ->middleware('permission:permissions.delete')
            ->name('destroy');

        /*
        |--------------------------------------------------------------------------
        | Permission Restore
        |--------------------------------------------------------------------------
        */

        Route::post(
            '/{permission}/restore',
            [PermissionController::class, 'restore']
        )
            ->middleware('permission:permissions.restore')
            ->name('restore');

        /*
        |--------------------------------------------------------------------------
        | Permission Force Delete
        |--------------------------------------------------------------------------
        */

        Route::delete(
            '/{permission}/force',
            [PermissionController::class, 'forceDestroy']
        )
            ->middleware('permission:permissions.force_delete')
            ->name('force');

    });
