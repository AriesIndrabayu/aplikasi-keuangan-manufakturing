<?php

namespace App\Services\GeneralLedger\Contracts;

interface TrialBalanceServiceInterface
{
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
    ): array;
}
