<?php

namespace App\Services\GeneralLedger;

use App\Repositories\GeneralLedger\Contracts\TrialBalanceRepositoryInterface;
use App\Services\GeneralLedger\Contracts\TrialBalanceServiceInterface;

class TrialBalanceService implements TrialBalanceServiceInterface
{
    public function __construct(
        protected TrialBalanceRepositoryInterface $trialBalanceRepository
    ) {}

    /**
     * Mengambil laporan neraca saldo berdasarkan periode.
     *
     * @return array<int, array{
     *     account_id: int,
     *     account_code: string,
     *     account_name: string,
     *     account_type: string,
     *     normal_balance: string,
     *     opening_debit: string,
     *     opening_credit: string,
     *     movement_debit: string,
     *     movement_credit: string,
     *     ending_debit: string,
     *     ending_credit: string
     * }>
     */
    public function getTrialBalance(
        string $dateFrom,
        string $dateTo
    ): array {
        return $this->trialBalanceRepository->getTrialBalance(
            $dateFrom,
            $dateTo
        );
    }
}
