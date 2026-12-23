<?php

declare(strict_types=1);

namespace App\Services\FinancialReports\Contracts;

interface FinancialReportsServiceInterface
{
    /**
     * Retrieve balance sheet as of a specific date.
     *
     * @return array
     */
    public function getBalanceSheet(string $asOfDate): array;

    /**
     * Retrieve income statement for a specified period.
     *
     * @return array
     */
    public function getIncomeStatement(
        string $dateFrom,
        string $dateTo
    ): array;

    /**
     * Retrieve cash and bank summary for a specified period.
     *
     * @return array
     */
    public function getCashSummary(
        string $dateFrom,
        string $dateTo
    ): array;

    /**
     * Retrieve changes in equity for a specified period.
     *
     * @return array
     */
    public function getChangesInEquity(
        string $dateFrom,
        string $dateTo
    ): array;

    /**
     * Retrieve posted journal transactions.
     *
     * @param array $filters
     * @return array
     */
    public function getPostedTransactions(array $filters): array;

    public function getPostedTransactionsForExport(array $filters): array;
}
