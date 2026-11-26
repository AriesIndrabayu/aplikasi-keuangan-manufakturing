<?php

namespace App\Repositories\GeneralLedger\Contracts;

use App\Models\Account;
use Illuminate\Pagination\LengthAwarePaginator;

interface GeneralLedgerRepositoryInterface
{
    /**
     * Mengambil daftar akun COA untuk laporan Buku Besar.
     */
    public function paginateAccounts(
        array $filters
    ): LengthAwarePaginator;

    /**
     * Mengambil detail akun berdasarkan ID.
     */
    public function findAccountById(
        int $accountId
    ): ?Account;

    /**
     * Menghitung saldo akun sebelum tanggal awal periode.
     */
    public function getOpeningBalance(
        int $accountId,
        string $dateFrom
    ): string;

    /**
     * Menghitung total debit dan kredit dalam periode laporan.
     *
     * @return array{
     *     total_debit: string,
     *     total_credit: string
     * }
     */
    public function getPeriodTotals(
        int $accountId,
        string $dateFrom,
        string $dateTo
    ): array;

    /**
     * Mengambil mutasi transaksi akun dalam periode laporan.
     */
    public function paginateTransactions(
        int $accountId,
        array $filters
    ): LengthAwarePaginator;

    /**
     * Mengambil saldo berjalan untuk baris jurnal tertentu.
     *
     * Saldo dihitung dari seluruh riwayat jurnal akun,
     * tidak dipengaruhi filter tanggal maupun pencarian.
     *
     * @param  array<int>  $journalLineIds
     * @return array<int, string>
     */
    public function getRunningBalancesForLines(
        int $accountId,
        array $journalLineIds
    ): array;
}
