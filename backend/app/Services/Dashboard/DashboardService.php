<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use App\Models\User;
use App\Services\AccountPayable\Contracts\ApAgingServiceInterface;
use App\Services\AccountPayable\Contracts\ApOutstandingServiceInterface;
use App\Services\AccountReceivable\Contracts\ArAgingServiceInterface;
use App\Services\AccountReceivable\Contracts\ArOutstandingServiceInterface;
use App\Services\Authorization\Contracts\AuthorizationServiceInterface;
use App\Services\CashManagement\Contracts\CashBankBalanceServiceInterface;
use App\Services\Dashboard\Contracts\DashboardServiceInterface;
use App\Services\FinancialReports\Contracts\FinancialReportsServiceInterface;

class DashboardService implements DashboardServiceInterface
{
    public function __construct(
        private readonly AuthorizationServiceInterface $authorizationService,
        private readonly CashBankBalanceServiceInterface $cashBankBalanceService,
        private readonly FinancialReportsServiceInterface $financialReportsService,
        private readonly ArOutstandingServiceInterface $arOutstandingService,
        private readonly ArAgingServiceInterface $arAgingService,
        private readonly ApOutstandingServiceInterface $apOutstandingService,
        private readonly ApAgingServiceInterface $apAgingService,
    ) {
    }

    /**
     * Mengambil ringkasan data Dashboard sesuai permission pengguna.
     *
     * @param User $user
     * @param array{
     *     date_from: string,
     *     date_to: string,
     *     as_of_date?: string
     * } $filters
     *
     * @return array<string, mixed>
     */
    public function getDashboardData(
        User $user,
        array $filters
    ): array {
        $dateFrom = $filters['date_from'];
        $dateTo = $filters['date_to'];
        $asOfDate = $filters['as_of_date'] ?? $dateTo;

        $hasPermission = fn (string $permission): bool =>
            $this->authorizationService->hasPermission(
                $user,
                $permission
            );

        $cashBank = null;

        if ($hasPermission('cash_bank_balances.view')) {
            $cashBank = [
                'accounts' => $this->cashBankBalanceService
                    ->getBalances($dateFrom, $dateTo)
                    ->values()
                    ->all(),
            ];
        }

        $accountsReceivable = null;

        if ($hasPermission('ar_invoices.view')) {
            $accountsReceivable = [
                'outstanding' => $this->arOutstandingService
                    ->getSummary(),
                'aging' => $this->arAgingService
                    ->getSummary($asOfDate),
            ];
        }

        $accountsPayable = [
            'outstanding' => null,
            'aging' => null,
        ];

        if ($hasPermission('ap_outstanding.view')) {
            $accountsPayable['outstanding'] = $this->apOutstandingService
                ->getSummary();
        }

        if ($hasPermission('ap_aging.view')) {
            $accountsPayable['aging'] = $this->apAgingService
                ->getSummary($asOfDate);
        }

        $financialReports = null;

        if ($hasPermission('financial_reports.view')) {
            $financialReports = [
                'balance_sheet' => $this->financialReportsService
                    ->getBalanceSheet($asOfDate),
                'income_statement' => $this->financialReportsService
                    ->getIncomeStatement($dateFrom, $dateTo),
                'cash_summary' => $this->financialReportsService
                    ->getCashSummary($dateFrom, $dateTo),
            ];
        }

        return [
            'filters' => [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'as_of_date' => $asOfDate,
            ],
            'cash_bank' => $cashBank,
            'accounts_receivable' => $accountsReceivable,
            'accounts_payable' => $accountsPayable,
            'financial_reports' => $financialReports,
        ];
    }
}
