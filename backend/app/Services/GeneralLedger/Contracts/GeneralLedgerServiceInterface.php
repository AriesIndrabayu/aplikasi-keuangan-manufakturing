<?php

namespace App\Services\GeneralLedger\Contracts;

use Illuminate\Pagination\LengthAwarePaginator;

interface GeneralLedgerServiceInterface
{
    /**
     * Mengambil daftar akun Buku Besar.
     */
    public function paginateAccounts(
        array $filters
    ): LengthAwarePaginator;

    /**
     * Mengambil ringkasan Buku Besar suatu akun.
     */
    public function getAccountSummary(
        int $accountId,
        array $filters
    ): array;

    /**
     * Mengambil mutasi transaksi dengan saldo berjalan.
     */
    public function paginateTransactions(
        int $accountId,
        array $filters
    ): LengthAwarePaginator;
}
