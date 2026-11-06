<?php

use App\Http\Controllers\Api\V1\Master\CostCenterController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Cost Center Routes
|--------------------------------------------------------------------------
|
| All routes require an authenticated API user.
| Authorization is enforced through granular permissions.
|
*/

Route::middleware('auth:api')
    ->prefix('cost-centers')
    ->name('cost-centers.')
    ->group(function () {

        Route::get('/', [CostCenterController::class, 'index'])
            ->middleware('permission:cost_centers.view')
            ->name('index');

        Route::get('/trashed', [CostCenterController::class, 'trashed'])
            ->middleware('permission:cost_centers.view')
            ->name('trashed');

        Route::get('/{costCenter}', [CostCenterController::class, 'show'])
            ->whereNumber('costCenter')
            ->middleware('permission:cost_centers.view')
            ->name('show');

        Route::post('/', [CostCenterController::class, 'store'])
            ->middleware('permission:cost_centers.create')
            ->name('store');

        Route::put('/{costCenter}', [CostCenterController::class, 'update'])
            ->whereNumber('costCenter')
            ->middleware('permission:cost_centers.update')
            ->name('update');

        Route::patch('/{costCenter}', [CostCenterController::class, 'update'])
            ->whereNumber('costCenter')
            ->middleware('permission:cost_centers.update')
            ->name('update.patch');

        Route::delete('/{costCenter}', [CostCenterController::class, 'destroy'])
            ->whereNumber('costCenter')
            ->middleware('permission:cost_centers.delete')
            ->name('destroy');

        Route::post('/{costCenter}/restore', [CostCenterController::class, 'restore'])
            ->whereNumber('costCenter')
            ->middleware('permission:cost_centers.restore')
            ->name('restore');

        Route::delete('/{costCenter}/force', [CostCenterController::class, 'forceDestroy'])
            ->whereNumber('costCenter')
            ->middleware('permission:cost_centers.force_delete')
            ->name('force-destroy');
    });
