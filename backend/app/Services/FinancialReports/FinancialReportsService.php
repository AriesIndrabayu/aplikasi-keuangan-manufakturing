<?php

declare(strict_types=1);

namespace App\Services\FinancialReports;

use App\Repositories\FinancialReports\Contracts\FinancialReportsRepositoryInterface;
use App\Services\FinancialReports\Contracts\FinancialReportsServiceInterface;

class FinancialReportsService implements FinancialReportsServiceInterface
{
    public function __construct(
        private readonly FinancialReportsRepositoryInterface $repository
    ) {
    }

    public function getBalanceSheet(string $asOfDate): array
    {
        return $this->repository->getBalanceSheet($asOfDate);
    }

    public function getIncomeStatement(
        string $dateFrom,
        string $dateTo
    ): array {
        return $this->repository->getIncomeStatement(
            $dateFrom,
            $dateTo
        );
    }

    public function getCashSummary(
        string $dateFrom,
        string $dateTo
    ): array {
        return $this->repository->getCashSummary(
            $dateFrom,
            $dateTo
        );
    }

    public function getChangesInEquity(
        string $dateFrom,
        string $dateTo
    ): array {
        return $this->repository->getChangesInEquity(
            $dateFrom,
            $dateTo
        );
    }

    public function getPostedTransactions(array $filters): array
    {
        return $this->repository->getPostedTransactions($filters);
    }

    public function getPostedTransactionsForExport(array $filters): array
    {
        return $this->repository->getPostedTransactionsForExport($filters);
    }
}
