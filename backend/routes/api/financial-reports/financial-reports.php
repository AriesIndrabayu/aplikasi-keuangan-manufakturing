<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\Exports\FinancialReportExportController;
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

        // PDF Exports
        Route::get('/balance-sheet/export/pdf', [FinancialReportExportController::class, 'balanceSheet'])
            ->middleware('permission:financial_reports.view')
            ->name('balance_sheet.export.pdf');

        Route::get('/income-statement/export/pdf', [FinancialReportExportController::class, 'incomeStatement'])
            ->middleware('permission:financial_reports.view')
            ->name('income_statement.export.pdf');

        Route::get('/cash-summary/export/pdf', [FinancialReportExportController::class, 'cashSummary'])
            ->middleware('permission:financial_reports.view')
            ->name('cash_summary.export.pdf');

        Route::get('/changes-in-equity/export/pdf', [FinancialReportExportController::class, 'changesInEquity'])
            ->middleware('permission:financial_reports.view')
            ->name('changes_in_equity.export.pdf');


        Route::get('/posted-transactions/export/pdf', [
            FinancialReportExportController::class,
            'postedTransactions',
        ])->middleware('permission:financial_reports.view')
            ->name('posted_transactions.export.pdf');

        Route::get('/posted-transactions/export/excel', [
            FinancialReportExportController::class,
            'postedTransactionsExcel',
        ])->middleware('permission:financial_reports.view')
            ->name('posted_transactions.export.excel');

        // Excel Export
        Route::get('/balance-sheet/export/excel', [
            FinancialReportExportController::class,
            'balanceSheetExcel',
        ])->middleware('permission:financial_reports.view')
            ->name('balance_sheet.export.excel');

        Route::get('/income-statement/export/excel', [
            FinancialReportExportController::class,
            'incomeStatementExcel',
        ])->middleware('permission:financial_reports.view')
            ->name('income_statement.export.excel');

        Route::get('/cash-summary/export/excel', [
            FinancialReportExportController::class,
            'cashSummaryExcel',
        ])->middleware('permission:financial_reports.view')
            ->name('cash_summary.export.excel');

        Route::get('/changes-in-equity/export/excel', [
            FinancialReportExportController::class,
            'changesInEquityExcel',
        ])->middleware('permission:financial_reports.view')
            ->name('changes_in_equity.export.excel');
    });
