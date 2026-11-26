<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\Budget\BudgetController;
use App\Http\Controllers\Api\V1\Budget\BudgetLineController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:api')
    ->prefix('budgets')
    ->name('budgets.')
    ->group(function () {
        // Menampilkan daftar budget
        Route::get('/', [BudgetController::class, 'index'])
            ->middleware('permission:budget.view')
            ->name('index');

        // Menampilkan daftar budget yang sudah soft-deleted
        Route::get('/trashed', [BudgetController::class, 'trashed'])
            ->middleware('permission:budget.view')
            ->name('trashed');

        // Membuat budget
        Route::post('/', [BudgetController::class, 'store'])
            ->middleware('permission:budget.create')
            ->name('store');

        // Menampilkan detail anggaran
        Route::get('/{budget}/lines', [BudgetLineController::class, 'index'])
            ->whereNumber('budget')
            ->middleware('permission:budget.view')
            ->name('lines.index');

        // Menambahkan detail anggaran
        Route::post('/{budget}/lines', [BudgetLineController::class, 'store'])
            ->whereNumber('budget')
            ->middleware('permission:budget.update')
            ->name('lines.store');

        // Mengubah detail anggaran
        Route::put('/{budget}/lines/{line}', [BudgetLineController::class, 'update'])
            ->whereNumber('budget')
            ->whereNumber('line')
            ->middleware('permission:budget.update')
            ->name('lines.update');

        // Menghapus detail anggaran
        Route::delete('/{budget}/lines/{line}', [BudgetLineController::class, 'destroy'])
            ->whereNumber('budget')
            ->whereNumber('line')
            ->middleware('permission:budget.update')
            ->name('lines.destroy');

        // Menampilkan detail budget
        Route::get('/{budget}', [BudgetController::class, 'show'])
            ->whereNumber('budget')
            ->middleware('permission:budget.view')
            ->name('show');

        // Mengubah budget
        Route::put('/{budget}', [BudgetController::class, 'update'])
            ->whereNumber('budget')
            ->middleware('permission:budget.update')
            ->name('update');

        // Menghapus budget
        Route::delete('/{budget}', [BudgetController::class, 'destroy'])
            ->whereNumber('budget')
            ->middleware('permission:budget.delete')
            ->name('destroy');
        // Memulihkan budget yang sudah soft-deleted
        Route::post('/{budget}/restore', [BudgetController::class, 'restore'])
            ->whereNumber('budget')
            ->middleware('permission:budget.restore')
            ->name('restore');

        // Menghapus permanen budget yang sudah soft-deleted
        Route::delete('/{budget}/force', [BudgetController::class, 'forceDelete'])
            ->whereNumber('budget')
            ->middleware('permission:budget.force_delete')
            ->name('force-delete');
    });
