<?php

use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Auth\CurrentUserMenuController;
use App\Http\Controllers\Api\V1\Authorization\SuperAdminBootstrapController;
use App\Http\Controllers\Api\V1\Bootstrap\BootstrapController;
use App\Http\Controllers\Api\V1\Developer\DeveloperCredentialBootstrapController;
use App\Http\Controllers\Api\V1\Developer\DeveloperSeedController;
use App\Http\Controllers\Api\V1\Foundation\FoundationTestController;
use App\Http\Controllers\Api\V1\LicenseController;
use App\Http\Controllers\Api\V1\Menu\MenuController;
use App\Http\Controllers\Api\V1\Menu\MenuRoleController;
use App\Http\Controllers\Api\V1\Permission\PermissionController;
use App\Http\Controllers\Api\V1\Role\RoleController;
use App\Http\Controllers\Api\V1\RolePermission\RolePermissionController;
use App\Http\Controllers\Api\V1\TenantProvisioningController;
use App\Http\Controllers\Api\V1\User\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| API routes for Sistem Monitoring Produksi AJP.
|
*/

Route::prefix('v1')
    ->name('api.v1.')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Developer Credential Bootstrap
        |--------------------------------------------------------------------------
        |
        | Initial creation of Developer Credential.
        | This endpoint intentionally does not use developer.signature
        | because the credential does not exist yet.
        |
        */
        // ✅
        Route::prefix('developer')
            ->name('developer.')
            ->group(function () {

                Route::post(
                    '/credentials/bootstrap',
                    [DeveloperCredentialBootstrapController::class, 'store']
                )->name('credentials.bootstrap');

            });

        /*
        |--------------------------------------------------------------------------
        | Developer Seed
        |--------------------------------------------------------------------------
        |
        | Seed/bootstrap credential operations require cryptographic
        | signed-request verification.
        |
        */
        // ✅
        Route::prefix('devel')
            ->name('devel.')
            ->group(function () {

                Route::post(
                    '/seed',
                    [DeveloperSeedController::class, 'store']
                )
                    ->middleware('developer.signature')
                    ->name('seed');

            });

        // ✅
        Route::prefix('devel')
            ->name('devel.')
            ->middleware(['auth:api', 'license'])
            ->group(function () {

                Route::prefix('users')
                    ->name('users.')
                    ->middleware('developer.account')
                    ->group(function () {

                        Route::post(
                            '/super-admin',
                            [SuperAdminBootstrapController::class, 'store']
                        )->name('super-admin.store');

                        Route::delete(
                            '/super-admin/{user}',
                            [SuperAdminBootstrapController::class, 'destroy']
                        )->name('super-admin.destroy');

                    });

            });

        /*
        |--------------------------------------------------------------------------
        | Developer Bootstrap / B2B
        |--------------------------------------------------------------------------
        |
        | Developer-to-backend communication requires B2B authentication.
        | The developer.b2b middleware performs the complete signed-request
        | verification flow through DeveloperSignatureVerifier.
        |
        */

        Route::prefix('bootstrap')
            ->name('bootstrap.')
            ->middleware('developer.b2b')
            ->group(function () {

                Route::post(
                    '/',
                    [BootstrapController::class, 'store']
                )->name('store');

            });
        /*
        |------------------------------------------------------------------------
        | License
        |------------------------------------------------------------------------
        |
        | License generation endpoint.
        | Authorization / B2B protection will be added in 6.1.6.5.
        |
        */
        // ✅
        Route::post(
            '/licenses',
            [LicenseController::class, 'store']
        )
            ->middleware('developer.b2b')
            ->name('licenses.store');
        // ✅
        Route::post(
            '/licenses/{license}/renew',
            [LicenseController::class, 'renew']
        )
            ->middleware('developer.b2b')
            ->name('licenses.renew');

        // ✅
        Route::post(
            '/licenses/{license}/suspend',
            [LicenseController::class, 'suspend']
        )
            ->middleware('developer.b2b')
            ->name('licenses.suspend');

        // ✅
        Route::post(
            '/licenses/{license}/activate',
            [LicenseController::class, 'activate']
        )
            ->middleware('developer.b2b')
            ->name('licenses.activate');

        /*
        |------------------------------------------------------------------------
        | Tenant
        |------------------------------------------------------------------------
        |
        | Tenant generation endpoint.
        | Authorization / B2B protection will be added in 6.1.6.5.
        |
        */
        // ✅
        Route::post(
            '/tenant/provision',
            [TenantProvisioningController::class, 'store']
        )
            ->middleware('developer.b2b')
            ->name('tenant.provision');

        /*
        |--------------------------------------------------------------------------
        | Public Routes
        |--------------------------------------------------------------------------
        */
        // ✅
        Route::prefix('auth')
            ->name('auth.')
            ->group(function () {

                Route::post(
                    '/login',
                    [AuthController::class, 'login']
                )
                    ->middleware('license')
                    ->name('login');

                Route::post(
                    '/forgot-password',
                    [AuthController::class, 'forgotPassword']
                )
                    ->middleware('license')
                    ->name('forgot-password');

                Route::post(
                    '/reset-password/verify',
                    [AuthController::class, 'verifyResetPassword']
                )
                    ->middleware('license')
                    ->name('reset-password.verify');

                Route::post(
                    '/reset-password',
                    [AuthController::class, 'resetPassword']
                )
                    ->middleware('license')
                    ->name('reset-password');

                Route::get(
                    '/me',
                    [AuthController::class, 'me']
                )
                    ->middleware('auth:api')
                    ->name('me');

                Route::get('/menus', [CurrentUserMenuController::class, 'index'])
                    ->middleware('auth:api')
                    ->name('menus');

                Route::post(
                    '/refresh',
                    [AuthController::class, 'refresh']
                )
                    ->middleware('auth:api')
                    ->name('refresh');

                Route::post(
                    '/logout',
                    [AuthController::class, 'logout']
                )
                    ->middleware('auth:api')
                    ->name('logout');

                Route::post(
                    '/change-password',
                    [AuthController::class, 'changePassword']
                )
                    ->middleware('auth:api')
                    ->name('change-password');

            });

        /*
        |--------------------------------------------------------------------------
        | Developer Bootstrap
        |--------------------------------------------------------------------------
        |
        | Bootstrap operations remain protected by developer signed request.
        |
        */
        // ✅
        Route::prefix('bootstrap')
            ->name('bootstrap.')
            ->middleware('developer.signature')
            ->group(function () {

                Route::post(
                    '/',
                    [BootstrapController::class, 'store']
                )->name('store');

            });

        /*
        |--------------------------------------------------------------------------
        | Foundation
        |--------------------------------------------------------------------------
        */
        // ✅
        Route::prefix('foundation')
            ->name('foundation.')
            ->middleware('license')
            ->group(function () {

                Route::post(
                    '/test',
                    [FoundationTestController::class, 'store']
                )->name('test');

            });

        /*
        |--------------------------------------------------------------------------
        | Authenticated Routes
        |--------------------------------------------------------------------------
        */

        Route::middleware(['auth:api'])
            ->group(function () {

                /*
                |------------------------------------------------------------------
                | User Management
                |------------------------------------------------------------------
                */
                // ✅
                Route::prefix('users')
                    ->name('users.')
                    ->group(function () {

                        /*
                        |----------------------------------------------------------
                        | View
                        |----------------------------------------------------------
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

                        /*
                        |----------------------------------------------------------
                        | Create
                        |----------------------------------------------------------
                        */

                        Route::post(
                            '/',
                            [UserController::class, 'store']
                        )
                            ->middleware('permission:users.create')
                            ->name('store');

                        /*
                        |----------------------------------------------------------
                        | Update
                        |----------------------------------------------------------
                        */

                        Route::match(
                            ['put', 'patch'],
                            '/{user}',
                            [UserController::class, 'update']
                        )
                            ->middleware('permission:users.update')
                            ->name('update');

                        /*
                        |----------------------------------------------------------
                        | Delete
                        |----------------------------------------------------------
                        */

                        Route::delete(
                            '/{user}',
                            [UserController::class, 'destroy']
                        )
                            ->middleware('permission:users.delete')
                            ->name('destroy');

                        /*
                        |----------------------------------------------------------
                        | User Role Management
                        |----------------------------------------------------------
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
                /*
                |--------------------------------------------------------------------------
                | Role Management
                |--------------------------------------------------------------------------
                */
                // ✅
                Route::prefix('roles')
                    ->name('roles.')
                    ->group(function () {

                        /*
                        |--------------------------------------------------------------------------
                        | View
                        |--------------------------------------------------------------------------
                        */

                        Route::get(
                            '/',
                            [RoleController::class, 'index']
                        )
                            ->middleware('permission:roles.view')
                            ->name('index');

                        Route::get('/trashed', [RoleController::class, 'trashed'])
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
                        | Create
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
                        | Update
                        |--------------------------------------------------------------------------
                        */

                        Route::put('/{role}', [RoleController::class, 'update'])
                            ->middleware('permission:roles.update')
                            ->name('update');

                        Route::patch('/{role}', [RoleController::class, 'update'])
                            ->middleware('permission:roles.update')
                            ->name('update.patch');

                        /*
                        |--------------------------------------------------------------------------
                        | Delete
                        |--------------------------------------------------------------------------
                        */

                        Route::delete('/{role}', [RoleController::class, 'destroy'])
                            ->middleware('permission:roles.delete')
                            ->name('destroy');

                        /*
                        |--------------------------------------------------------------------------
                        | Restore
                        |--------------------------------------------------------------------------
                        */

                        Route::post('/{role}/restore', [RoleController::class, 'restore'])
                            ->middleware('permission:roles.restore')
                            ->name('restore');

                        /*
                        |--------------------------------------------------------------------------
                        | Force Delete
                        |--------------------------------------------------------------------------
                        */

                        Route::delete('/{role}/force', [RoleController::class, 'forceDestroy'])
                            ->middleware('permission:roles.force_delete')
                            ->name('force-destroy');

                    });

                /*
                |--------------------------------------------------------------------------
                | Menu Management
                |--------------------------------------------------------------------------
                */
                // ✅
                Route::prefix('menus')->name('menus.')->group(function () {

                    /*
                    |--------------------------------------------------------------------------
                    | Menu View
                    |--------------------------------------------------------------------------
                    */
                    Route::get('/', [MenuController::class, 'index'])
                        ->middleware('permission:menus.view')
                        ->name('index');

                    Route::get('/{menu}', [MenuController::class, 'show'])
                        ->middleware('permission:menus.view')
                        ->name('show');

                    /*
                    |--------------------------------------------------------------------------
                    | Menu Create
                    |--------------------------------------------------------------------------
                    */

                    Route::post('/', [MenuController::class, 'store'])
                        ->middleware('permission:menus.create')
                        ->name('store');

                    /*
                    |--------------------------------------------------------------------------
                    | Menu Update
                    |--------------------------------------------------------------------------
                    */

                    Route::put('/{menu}', [MenuController::class, 'update'])
                        ->middleware('permission:menus.update')
                        ->name('update');

                    Route::patch('/{menu}', [MenuController::class, 'update'])
                        ->middleware('permission:menus.update')
                        ->name('update.patch');

                    /*
                    |--------------------------------------------------------------------------
                    | Menu Delete
                    |--------------------------------------------------------------------------
                    */

                    Route::delete('/{menu}', [MenuController::class, 'destroy'])
                        ->middleware('permission:menus.delete')
                        ->name('destroy');
                    /*
                    |------------------------------------------------------------------
                    | Role ↔ Menu Assignment
                    |------------------------------------------------------------------
                    */
                    Route::get('/{menu}/roles', [MenuRoleController::class, 'index'])
                        ->middleware('permission:menus.roles.manage')
                        ->name('roles.index');

                    Route::post('/{menu}/roles', [MenuRoleController::class, 'store'])
                        ->middleware('permission:menus.roles.manage')
                        ->name('roles.store');

                    Route::put('/{menu}/roles', [MenuRoleController::class, 'update'])
                        ->middleware('permission:menus.roles.manage')
                        ->name('roles.update');

                    Route::patch('/{menu}/roles', [MenuRoleController::class, 'update'])
                        ->middleware('permission:menus.roles.manage')
                        ->name('roles.update.patch');

                    Route::delete('/{menu}/roles/{role}', [MenuRoleController::class, 'destroy'])
                        ->middleware('permission:menus.roles.manage')
                        ->name('roles.destroy');
                });

                /*
                |--------------------------------------------------------------------------
                | Permission CRUD
                |--------------------------------------------------------------------------
                */
                // ✅
                Route::prefix('permissions')
                    ->name('permissions.')
                    ->group(function () {

                        /*
                        |--------------------------------------------------------------------------
                        | View
                        |--------------------------------------------------------------------------
                        */
                        Route::get('/', [PermissionController::class, 'index'])
                            ->middleware('permission:permissions.view')
                            ->name('index');

                        Route::get('/trashed', [PermissionController::class, 'trashed'])
                            ->middleware('permission:permissions.view')
                            ->name('trashed');

                        Route::get('/{permission}', [PermissionController::class, 'show'])
                            ->middleware('permission:permissions.view')
                            ->name('show');

                        /*
                        |--------------------------------------------------------------------------
                        | Create
                        |--------------------------------------------------------------------------
                        */

                        Route::post('/', [PermissionController::class, 'store'])
                            ->middleware('permission:permissions.create')
                            ->name('store');

                        /*
                        |--------------------------------------------------------------------------
                        | Update
                        |--------------------------------------------------------------------------
                        */

                        Route::put('/{permission}', [PermissionController::class, 'update'])
                            ->middleware('permission:permissions.update')
                            ->name('update');

                        Route::patch('/{permission}', [PermissionController::class, 'update'])
                            ->middleware('permission:permissions.update')
                            ->name('update.patch');

                        /*
                        |--------------------------------------------------------------------------
                        | Delete
                        |--------------------------------------------------------------------------
                        */

                        Route::delete('/{permission}', [PermissionController::class, 'destroy'])
                            ->middleware('permission:permissions.delete')
                            ->name('destroy');

                        /*
                        |--------------------------------------------------------------------------
                        | Restore
                        |--------------------------------------------------------------------------
                        */

                        Route::post('/{permission}/restore', [PermissionController::class, 'restore'])
                            ->middleware('permission:permissions.restore')
                            ->name('restore');

                        /*
                        |--------------------------------------------------------------------------
                        | Force Delete
                        |--------------------------------------------------------------------------
                        */

                        Route::delete('/{permission}/force', [PermissionController::class, 'forceDestroy'])
                            ->middleware('permission:permissions.force_delete')
                            ->name('force');
                    });

                /*
                |--------------------------------------------------------------------------
                | Role ↔ Permission Assignment
                |--------------------------------------------------------------------------
                */
                // ✅
                Route::prefix('roles/{role}/permissions')
                    ->name('roles.permissions.')
                    ->group(function () {
                        Route::get('/', [RolePermissionController::class, 'index'])
                            ->middleware('permission:roles.permissions.manage')
                            ->name('index');

                        Route::post('/', [RolePermissionController::class, 'store'])
                            ->middleware('permission:roles.permissions.manage')
                            ->name('store');

                        Route::put('/', [RolePermissionController::class, 'update'])
                            ->middleware('permission:roles.permissions.manage')
                            ->name('update');

                        Route::patch('/', [RolePermissionController::class, 'update'])
                            ->middleware('permission:roles.permissions.manage')
                            ->name('patch');

                        Route::delete('/{permission}', [RolePermissionController::class, 'destroy'])
                            ->middleware('permission:roles.permissions.manage')
                            ->name('destroy');
                    });

                /*
                |--------------------------------------------------------------------------
                | Master Data
                |--------------------------------------------------------------------------
                */

                // Implemented in Activity 7.

                /*
                |--------------------------------------------------------------------------
                | Target Produksi
                |--------------------------------------------------------------------------
                */

                // Implemented in Activity 8.

                /*
                |--------------------------------------------------------------------------
                | Work Order
                |--------------------------------------------------------------------------
                */

                // Implemented in Activity 9.

                /*
                |--------------------------------------------------------------------------
                | Produksi Mesin
                |--------------------------------------------------------------------------
                */

                // Implemented in Activity 10.

                /*
                |--------------------------------------------------------------------------
                | Quality Control
                |--------------------------------------------------------------------------
                */

                // Implemented in Activity 11.

                /*
                |--------------------------------------------------------------------------
                | Packing
                |--------------------------------------------------------------------------
                */

                // Implemented in Activity 12.

                /*
                |--------------------------------------------------------------------------
                | Penerimaan Barang Jadi / Gudang
                |--------------------------------------------------------------------------
                */

                // Implemented in Activity 13.

                /*
                |--------------------------------------------------------------------------
                | Dashboard & KPI
                |--------------------------------------------------------------------------
                */

                // Implemented in Activity 14.

                /*
                |--------------------------------------------------------------------------
                | Reporting & Export
                |--------------------------------------------------------------------------
                */

                // Implemented in Activity 15.

            });

    });

/*
|--------------------------------------------------------------------------
| Testing Routes
|--------------------------------------------------------------------------
|
| These routes are available only in the testing environment.
|
*/

if (app()->environment('testing')) {

    Route::middleware(['auth:api', 'permission:users.view'])
        ->get('/v1/testing/authorization/users-view', function () {
            return response()->json([
                'data' => [
                    'message' => 'Permission users.view diterima.',
                ],
            ]);
        })
        ->name('api.v1.testing.authorization.users-view');

    Route::middleware(['auth:api', 'permission:permission.does_not_exist'])
        ->get('/v1/testing/authorization/unknown-permission', function () {
            return response()->json([
                'data' => [
                    'message' => 'Unknown permission diterima.',
                ],
            ]);
        });

    Route::middleware('throttle:2,1')
        ->get('/v1/testing/rate-limit', function () {
            return response()->json([
                'data' => [
                    'message' => 'Rate limit test',
                ],
            ]);
        })
        ->name('api.v1.testing.rate-limit');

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
        },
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
        },
    )->name('api.v1.testing.exception-log-sensitive');
}
