<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\Dashboard\DashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:api', 'permission:dashboard.view'])
    ->get('/dashboard', [DashboardController::class, 'index'])
    ->name('dashboard.index');
