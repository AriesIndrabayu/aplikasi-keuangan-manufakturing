<?php

use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Auth\CurrentUserMenuController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
|
| Routes for authentication, password recovery, current user, and
| authenticated session management.
|
*/

/*
|--------------------------------------------------------------------------
| Public Authentication
|--------------------------------------------------------------------------
|
| These endpoints require a valid application license but do not
| require an authenticated user.
|
*/

Route::prefix('auth')
    ->name('auth.')
    ->middleware('license')
    ->group(function () {

        Route::post(
            '/login',
            [AuthController::class, 'login']
        )->name('login');

        Route::post(
            '/forgot-password',
            [AuthController::class, 'forgotPassword']
        )->name('forgot-password');

        Route::post(
            '/reset-password/verify',
            [AuthController::class, 'verifyResetPassword']
        )->name('reset-password.verify');

        Route::post(
            '/reset-password',
            [AuthController::class, 'resetPassword']
        )->name('reset-password');

    });

/*
|--------------------------------------------------------------------------
| Authenticated User
|--------------------------------------------------------------------------
|
| These endpoints require a valid authenticated API user.
|
*/

Route::prefix('auth')
    ->name('auth.')
    ->middleware('auth:api')
    ->group(function () {

        Route::get(
            '/me',
            [AuthController::class, 'me']
        )->name('me');

        Route::get(
            '/menus',
            [CurrentUserMenuController::class, 'index']
        )->name('menus');

        Route::post(
            '/refresh',
            [AuthController::class, 'refresh']
        )->name('refresh');

        Route::post(
            '/logout',
            [AuthController::class, 'logout']
        )->name('logout');

        Route::post(
            '/change-password',
            [AuthController::class, 'changePassword']
        )->name('change-password');

    });

/*
                  AUTHENTICATION
                        │
          ┌─────────────┴─────────────┐
          │                           │
        PUBLIC                    AUTHENTICATED
          │                           │
       login                          me
          │                           menus
          │                           refresh
          │                           logout
          │                           change-password
          │
       password
       recovery
          │
    ┌─────┴──────┐
    │            │
 forgot       reset
*/
