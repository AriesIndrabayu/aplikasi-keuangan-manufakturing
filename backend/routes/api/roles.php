<?php

use App\Http\Controllers\Api\V1\Role\RoleController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Role Management Routes
|--------------------------------------------------------------------------
|
| Routes for role management including CRUD, soft-delete recovery,
| and permanent deletion.
|
| All routes require an authenticated API user.
| Authorization is enforced through granular permissions.
|
*/

Route::middleware('auth:api')
    ->prefix('roles')
    ->name('roles.')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Role View
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/',
            [RoleController::class, 'index']
        )
            ->middleware('permission:roles.view')
            ->name('index');

        /*
        |----------------------------------------------------------------------
        | Trashed Roles
        |----------------------------------------------------------------------
        */

        Route::get(
            '/trashed',
            [RoleController::class, 'trashed']
        )
            ->middleware('permission:roles.view')
            ->name('trashed');

        Route::get(
            '/{role}',
            [RoleController::class, 'show']
        )
            ->middleware('permission:roles.view')
            ->name('show');

        /*
        |--------------------------------------------------------------------------
        | Role Create
        |--------------------------------------------------------------------------
        */

        Route::post(
            '/',
            [RoleController::class, 'store']
        )
            ->middleware('permission:roles.create')
            ->name('store');

        /*
        |--------------------------------------------------------------------------
        | Role Update
        |--------------------------------------------------------------------------
        */

        Route::put(
            '/{role}',
            [RoleController::class, 'update']
        )
            ->middleware('permission:roles.update')
            ->name('update');

        Route::patch(
            '/{role}',
            [RoleController::class, 'update']
        )
            ->middleware('permission:roles.update')
            ->name('update.patch');

        /*
        |--------------------------------------------------------------------------
        | Role Soft Delete
        |--------------------------------------------------------------------------
        */

        Route::delete(
            '/{role}',
            [RoleController::class, 'destroy']
        )
            ->middleware('permission:roles.delete')
            ->name('destroy');

        /*
        |--------------------------------------------------------------------------
        | Role Restore
        |--------------------------------------------------------------------------
        */

        Route::post(
            '/{role}/restore',
            [RoleController::class, 'restore']
        )
            ->middleware('permission:roles.restore')
            ->name('restore');

        /*
        |--------------------------------------------------------------------------
        | Role Force Delete
        |--------------------------------------------------------------------------
        */

        Route::delete(
            '/{role}/force',
            [RoleController::class, 'forceDestroy']
        )
            ->middleware('permission:roles.force_delete')
            ->name('force-destroy');

    });
