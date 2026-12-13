<?php

namespace App\Repositories\GeneralLedger\Contracts;

interface TrialBalanceRepositoryInterface
{
    /**
     * Mengambil data neraca saldo berdasarkan periode laporan.
     *
     * Data mencakup saldo awal, mutasi debit/kredit,
     * serta saldo akhir setiap akun COA level 4.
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
