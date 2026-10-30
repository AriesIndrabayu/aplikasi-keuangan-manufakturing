<?php

use App\Http\Controllers\Api\V1\Menu\MenuController;
use App\Http\Controllers\Api\V1\Menu\MenuRoleController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Menu Management Routes
|--------------------------------------------------------------------------
|
| Routes for menu management and role-menu assignment.
|
| All routes require an authenticated API user.
| Authorization is enforced through granular permissions.
|
*/

Route::middleware('auth:api')
    ->prefix('menus')
    ->name('menus.')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Menu CRUD
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/',
            [MenuController::class, 'index']
        )
            ->middleware('permission:menus.view')
            ->name('index');

        Route::get(
            '/{menu}',
            [MenuController::class, 'show']
        )
            ->middleware('permission:menus.view')
            ->name('show');

        Route::post(
            '/',
            [MenuController::class, 'store']
        )
            ->middleware('permission:menus.create')
            ->name('store');

        Route::put(
            '/{menu}',
            [MenuController::class, 'update']
        )
            ->middleware('permission:menus.update')
            ->name('update');

        Route::patch(
            '/{menu}',
            [MenuController::class, 'update']
        )
            ->middleware('permission:menus.update')
            ->name('update.patch');

        Route::delete(
            '/{menu}',
            [MenuController::class, 'destroy']
        )
            ->middleware('permission:menus.delete')
            ->name('destroy');

        /*
        |--------------------------------------------------------------------------
        | Role ↔ Menu Assignment
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/{menu}/roles',
            [MenuRoleController::class, 'index']
        )
            ->middleware('permission:menus.roles.manage')
            ->name('roles.index');

        Route::post(
            '/{menu}/roles',
            [MenuRoleController::class, 'store']
        )
            ->middleware('permission:menus.roles.manage')
            ->name('roles.store');

        Route::put(
            '/{menu}/roles',
            [MenuRoleController::class, 'update']
        )
            ->middleware('permission:menus.roles.manage')
            ->name('roles.update');

        Route::patch(
            '/{menu}/roles',
            [MenuRoleController::class, 'update']
        )
            ->middleware('permission:menus.roles.manage')
            ->name('roles.update.patch');

        Route::delete(
            '/{menu}/roles/{role}',
            [MenuRoleController::class, 'destroy']
        )
            ->middleware('permission:menus.roles.manage')
            ->name('roles.destroy');

    });
