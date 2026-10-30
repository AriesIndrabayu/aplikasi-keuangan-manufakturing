<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1 Routes
|--------------------------------------------------------------------------
*/

Route::prefix('v1')
    ->name('api.v1.')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Developer & B2B
        |--------------------------------------------------------------------------
        */

        require __DIR__.'/api/developer.php';
        require __DIR__.'/api/bootstrap.php';
        require __DIR__.'/api/licenses.php';
        require __DIR__.'/api/tenant.php';

        /*
        |--------------------------------------------------------------------------
        | Authentication & Foundation
        |--------------------------------------------------------------------------
        */

        require __DIR__.'/api/auth.php';
        require __DIR__.'/api/foundation.php';

        /*
        |--------------------------------------------------------------------------
        | Application Management & RBAC
        |--------------------------------------------------------------------------
        */

        require __DIR__.'/api/users.php';
        require __DIR__.'/api/roles.php';
        require __DIR__.'/api/menus.php';
        require __DIR__.'/api/permissions.php';
        require __DIR__.'/api/role-permissions.php';
    });

/*
|--------------------------------------------------------------------------
| Testing Routes
|--------------------------------------------------------------------------
|
| Testing routes must never be registered outside the testing environment.
|
*/

if (app()->environment('testing')) {
    require __DIR__.'/api/testing.php';
}
