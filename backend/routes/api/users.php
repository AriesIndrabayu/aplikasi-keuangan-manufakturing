<?php

use App\Http\Controllers\Api\V1\User\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| User Management Routes
|--------------------------------------------------------------------------
|
| Routes for user management and user-role assignment.
|
| All routes require an authenticated API user.
| Authorization is enforced through granular permissions.
|
*/

Route::middleware('auth:api')
    ->prefix('users')
    ->name('users.')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | User CRUD
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/',
            [UserController::class, 'index']
        )
            ->middleware('permission:users.view')
            ->name('index');

        Route::get(
            '/{user}',
            [UserController::class, 'show']
        )
            ->middleware('permission:users.view')
            ->name('show');

        Route::post(
            '/',
            [UserController::class, 'store']
        )
            ->middleware('permission:users.create')
            ->name('store');

        Route::match(
            ['put', 'patch'],
            '/{user}',
            [UserController::class, 'update']
        )
            ->middleware('permission:users.update')
            ->name('update');

        Route::delete(
            '/{user}',
            [UserController::class, 'destroy']
        )
            ->middleware('permission:users.delete')
            ->name('destroy');

        /*
        |--------------------------------------------------------------------------
        | User ↔ Role Assignment
        |--------------------------------------------------------------------------
        */

        Route::post(
            '/{user}/roles',
            [UserController::class, 'assignRole']
        )
            ->middleware('permission:users.roles.manage')
            ->name('roles.assign');

        Route::delete(
            '/{user}/roles/{role}',
            [UserController::class, 'removeRole']
        )
            ->middleware('permission:users.roles.manage')
            ->name('roles.remove');

        Route::put(
            '/{user}/roles',
            [UserController::class, 'syncRoles']
        )
            ->middleware('permission:users.roles.manage')
            ->name('roles.sync');
    });
