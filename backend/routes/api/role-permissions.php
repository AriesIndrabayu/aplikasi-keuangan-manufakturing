<?php

use App\Http\Controllers\Api\V1\RolePermission\RolePermissionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Role ↔ Permission Management Routes
|--------------------------------------------------------------------------
|
| Routes for managing the relationship between roles and permissions.
|
| All routes require an authenticated API user and the
| roles.permissions.manage authorization capability.
|
*/

Route::middleware('auth:api')
    ->prefix('roles/{role}/permissions')
    ->name('roles.permissions.')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | View Role Permissions
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/',
            [RolePermissionController::class, 'index']
        )
            ->middleware('permission:roles.permissions.manage')
            ->name('index');

        /*
        |--------------------------------------------------------------------------
        | Assign Permission
        |--------------------------------------------------------------------------
        */

        Route::post(
            '/',
            [RolePermissionController::class, 'store']
        )
            ->middleware('permission:roles.permissions.manage')
            ->name('store');

        /*
        |--------------------------------------------------------------------------
        | Update Permissions
        |--------------------------------------------------------------------------
        */

        Route::put(
            '/',
            [RolePermissionController::class, 'update']
        )
            ->middleware('permission:roles.permissions.manage')
            ->name('update');

        Route::patch(
            '/',
            [RolePermissionController::class, 'update']
        )
            ->middleware('permission:roles.permissions.manage')
            ->name('patch');

        /*
        |--------------------------------------------------------------------------
        | Remove Permission
        |--------------------------------------------------------------------------
        */

        Route::delete(
            '/{permission}',
            [RolePermissionController::class, 'destroy']
        )
            ->middleware('permission:roles.permissions.manage')
            ->name('destroy');

    });
