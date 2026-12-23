<?php

declare(strict_types=1);

namespace App\Repositories\FinancialReports\Contracts;

interface FinancialReportsRepositoryInterface
{
    public function getBalanceSheet(string $asOfDate): array;

    public function getIncomeStatement(
        string $dateFrom,
        string $dateTo
    ): array;

    public function getCashSummary(
        string $dateFrom,
        string $dateTo
    ): array;

    public function getChangesInEquity(
        string $dateFrom,
        string $dateTo
    ): array;

    public function getPostedTransactions(array $filters): array;

    public function getPostedTransactionsForExport(array $filters): array;
}
