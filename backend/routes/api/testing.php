<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Testing Routes
|--------------------------------------------------------------------------
|
| Routes used exclusively for automated/manual testing of:
|
| - Authorization
| - Unknown permissions
| - Rate limiting
| - Exception logging
|
| This file must only be loaded from api.php when the application
| environment is "testing".
|
*/

/*
|--------------------------------------------------------------------------
| Authorization Tests
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:api', 'permission:users.view'])
    ->get(
        '/v1/testing/authorization/users-view',
        function () {
            return response()->json([
                'data' => [
                    'message' => 'Permission users.view diterima.',
                ],
            ]);
        }
    )
    ->name('api.v1.testing.authorization.users-view');

Route::middleware([
    'auth:api',
    'permission:permission.does_not_exist',
])
    ->get(
        '/v1/testing/authorization/unknown-permission',
        function () {
            return response()->json([
                'data' => [
                    'message' => 'Unknown permission diterima.',
                ],
            ]);
        }
    );

/*
|--------------------------------------------------------------------------
| Rate Limit Test
|--------------------------------------------------------------------------
*/

Route::middleware('throttle:2,1')
    ->get(
        '/v1/testing/rate-limit',
        function () {
            return response()->json([
                'data' => [
                    'message' => 'Rate limit test',
                ],
            ]);
        }
    )
    ->name('api.v1.testing.rate-limit');

/*
|--------------------------------------------------------------------------
| Exception Logging Tests
|--------------------------------------------------------------------------
*/

Route::get(
    '/v1/testing/exception-log',
    function () {
        abort_unless(
            app()->environment('testing'),
            404
        );

        throw new RuntimeException(
            'Database connection failed internally.'
        );
    }
)->name('api.v1.testing.exception-log');

Route::post(
    '/v1/testing/exception-log-sensitive',
    function () {
        abort_unless(
            app()->environment('testing'),
            404
        );

        throw new RuntimeException(
            'Sensitive logging test exception.'
        );
    }
)->name('api.v1.testing.exception-log-sensitive');
