<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\FinancialReports\FinancialReportsController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:api')
    ->prefix('financial-reports')
    ->name('financial_reports.')
    ->group(function () {
        Route::get('/balance-sheet', [FinancialReportsController::class, 'balanceSheet'])
            ->middleware('permission:financial_reports.view')
            ->name('balance_sheet');

        Route::get('/income-statement', [FinancialReportsController::class, 'incomeStatement'])
            ->middleware('permission:financial_reports.view')
            ->name('income_statement');

        Route::get('/cash-summary', [FinancialReportsController::class, 'cashSummary'])
            ->middleware('permission:financial_reports.view')
            ->name('cash_summary');

        Route::get('/changes-in-equity', [FinancialReportsController::class, 'changesInEquity'])
            ->middleware('permission:financial_reports.view')
            ->name('changes_in_equity');

        Route::get('/posted-transactions', [FinancialReportsController::class, 'postedTransactions'])
            ->middleware('permission:financial_reports.view')
            ->name('posted_transactions');
    });
