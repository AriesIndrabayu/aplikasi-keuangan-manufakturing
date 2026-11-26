<?php

namespace App\Services\GeneralLedger;

use App\Exceptions\Api\BusinessException;
use App\Repositories\GeneralLedger\Contracts\GeneralLedgerRepositoryInterface;
use App\Services\GeneralLedger\Contracts\GeneralLedgerServiceInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class GeneralLedgerService implements GeneralLedgerServiceInterface
{
    public function __construct(
        protected GeneralLedgerRepositoryInterface $repository
    ) {}

    /**
     * Mengambil daftar akun Buku Besar.
     */
    public function paginateAccounts(
        array $filters
    ): LengthAwarePaginator {
        return $this->repository->paginateAccounts($filters);
    }

    /**
     * Mengambil ringkasan Buku Besar suatu akun.
     */
    public function getAccountSummary(
        int $accountId,
        array $filters
    ): array {
        $account = $this->repository->findAccountById($accountId);

        if (! $account) {
            throw new BusinessException(
                'ACCOUNT_NOT_FOUND',
                404
            );
        }

        $dateFrom = $filters['date_from'];
        $dateTo = $filters['date_to'];

        $openingBalance = $this->repository->getOpeningBalance(
            $accountId,
            $dateFrom
        );

        $totals = $this->repository->getPeriodTotals(
            $accountId,
            $dateFrom,
            $dateTo
        );

        $endingBalance = $this->calculateEndingBalance(
            $account->normal_balance,
            $openingBalance,
            $totals['total_debit'],
            $totals['total_credit']
        );

        return [
            'account' => $account,
            'period' => [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
            'opening_balance' => $openingBalance,
            'total_debit' => $totals['total_debit'],
            'total_credit' => $totals['total_credit'],
            'ending_balance' => $endingBalance,
        ];
    }

    /**
     * Mengambil mutasi transaksi dengan saldo berjalan.
     *
     * Saldo berjalan dihitung oleh Repository menggunakan
     * seluruh riwayat jurnal, bukan hanya transaksi yang
     * ditemukan oleh pencarian atau halaman aktif.
     */
    public function paginateTransactions(
        int $accountId,
        array $filters
    ): LengthAwarePaginator {
        $account = $this->repository->findAccountById($accountId);

        if (! $account) {
            throw new BusinessException(
                'ACCOUNT_NOT_FOUND',
                404
            );
        }

        $transactions = $this->repository->paginateTransactions(
            $accountId,
            $filters
        );

        $items = $transactions->getCollection();

        if ($items->isEmpty()) {
            return $transactions;
        }

        /*
         * Ambil seluruh ID journal_lines pada halaman aktif.
         */
        $journalLineIds = $items
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        /*
         * Ambil saldo kumulatif untuk setiap baris jurnal.
         *
         * Perhitungan tidak dipengaruhi filter search
         * maupun pagination.
         */
        $runningBalances = $this->repository->getRunningBalancesForLines(
            $accountId,
            $journalLineIds
        );

        /*
         * Tambahkan running_balance ke setiap JournalLine.
         */
        foreach ($items as $line) {
            $line->setAttribute(
                'running_balance',
                $runningBalances[$line->id] ?? '0.00'
            );
        }

        return $transactions;
    }

    /**
     * Menghitung saldo akhir berdasarkan saldo normal akun.
     */
    private function calculateEndingBalance(
        string $normalBalance,
        string $openingBalance,
        string $totalDebit,
        string $totalCredit
    ): string {
        if ($normalBalance === 'debit') {
            return bcadd(
                $openingBalance,
                bcsub($totalDebit, $totalCredit, 2),
                2
            );
        }

        return bcadd(
            $openingBalance,
            bcsub($totalCredit, $totalDebit, 2),
            2
        );
    }
}
