<?php

namespace App\Repositories\GeneralLedger;

use App\Models\Account;
use App\Models\JournalLine;
use App\Repositories\GeneralLedger\Contracts\GeneralLedgerRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class GeneralLedgerRepository implements GeneralLedgerRepositoryInterface
{
    /**
     * Mengambil daftar akun COA level 4 yang aktif.
     */
    public function paginateAccounts(
        array $filters
    ): LengthAwarePaginator {
        $query = Account::query()
            ->where('is_active', true)
            ->whereRaw('code REGEXP ?', ['^[1-5][1-9]{3}$']);

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(function (Builder $q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['account_type'])) {
            $query->where(
                'account_type',
                $filters['account_type']
            );
        }

        $perPage = min(
            max((int) ($filters['per_page'] ?? 15), 1),
            100
        );

        return $query
            ->orderBy('code')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Mengambil akun berdasarkan ID.
     */
    public function findAccountById(
        int $accountId
    ): ?Account {
        return Account::query()
            ->whereKey($accountId)
            ->where('is_active', true)
            ->whereRaw('code REGEXP ?', ['^[1-5][1-9]{3}$'])
            ->first();
    }

    /**
     * Menghitung saldo awal sebelum tanggal awal periode.
     *
     * Debit normal:
     * Debit - Kredit
     *
     * Kredit normal:
     * Kredit - Debit
     */
    public function getOpeningBalance(
        int $accountId,
        string $dateFrom
    ): string {
        $result = DB::table('journal_lines')
            ->join(
                'journal_entries',
                'journal_entries.id',
                '=',
                'journal_lines.journal_entry_id'
            )
            ->join(
                'accounts',
                'accounts.id',
                '=',
                'journal_lines.account_id'
            )
            ->where('journal_lines.account_id', $accountId)
            ->where('journal_entries.journal_date', '<', $dateFrom)
            ->whereIn(
                'journal_entries.status',
                ['posted', 'reversed']
            )
            ->whereNotNull('journal_entries.posted_at')
            ->selectRaw("
                COALESCE(
                    SUM(
                        CASE
                            WHEN accounts.normal_balance = 'debit'
                                THEN journal_lines.debit - journal_lines.credit
                            ELSE
                                journal_lines.credit - journal_lines.debit
                        END
                    ),
                    0
                ) AS opening_balance
            ")
            ->value('opening_balance');

        return (string) $result;
    }

    /**
     * Menghitung total debit dan kredit dalam periode.
     */
    public function getPeriodTotals(
        int $accountId,
        string $dateFrom,
        string $dateTo
    ): array {
        $result = JournalLine::query()
            ->join(
                'journal_entries',
                'journal_entries.id',
                '=',
                'journal_lines.journal_entry_id'
            )
            ->where('journal_lines.account_id', $accountId)
            ->whereBetween(
                'journal_entries.journal_date',
                [$dateFrom, $dateTo]
            )
            ->whereIn(
                'journal_entries.status',
                ['posted', 'reversed']
            )
            ->whereNotNull('journal_entries.posted_at')
            ->selectRaw('
                COALESCE(SUM(journal_lines.debit), 0) AS total_debit,
                COALESCE(SUM(journal_lines.credit), 0) AS total_credit
            ')
            ->first();

        return [
            'total_debit' => (string) $result->total_debit,
            'total_credit' => (string) $result->total_credit,
        ];
    }

    /**
     * Mengambil mutasi transaksi akun dalam periode.
     */
    public function paginateTransactions(
        int $accountId,
        array $filters
    ): LengthAwarePaginator {
        $query = JournalLine::query()
            ->with([
                'journalEntry:id,journal_number,journal_date,description,status,posted_at',
            ])
            ->where('account_id', $accountId)
            ->whereHas('journalEntry', function (Builder $q) use ($filters) {
                $q->whereIn('status', ['posted', 'reversed'])
                    ->whereNotNull('posted_at');

                if (! empty($filters['date_from'])) {
                    $q->where(
                        'journal_date',
                        '>=',
                        $filters['date_from']
                    );
                }

                if (! empty($filters['date_to'])) {
                    $q->where(
                        'journal_date',
                        '<=',
                        $filters['date_to']
                    );
                }

                if (! empty($filters['search'])) {
                    $search = trim($filters['search']);

                    $q->where(function (Builder $searchQuery) use ($search) {
                        $searchQuery
                            ->where('journal_number', 'like', "%{$search}%")
                            ->orWhere('description', 'like', "%{$search}%");
                    });
                }
            });

        $perPage = min(
            max((int) ($filters['per_page'] ?? 15), 1),
            100
        );

        return $query
            ->join(
                'journal_entries',
                'journal_entries.id',
                '=',
                'journal_lines.journal_entry_id'
            )
            ->select('journal_lines.*')
            ->orderBy('journal_entries.journal_date')
            ->orderBy('journal_entries.id')
            ->orderBy('journal_lines.id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Mengambil saldo berjalan untuk baris jurnal tertentu.
     *
     * Menggunakan SQL Window Function agar seluruh transaksi
     * sebelum dan sampai transaksi yang ditampilkan tetap dihitung.
     *
     * Filter search dan pagination tidak memengaruhi perhitungan saldo.
     *
     * @param  array<int>  $journalLineIds
     * @return array<int, string>
     */
    public function getRunningBalancesForLines(
        int $accountId,
        array $journalLineIds
    ): array {
        if (empty($journalLineIds)) {
            return [];
        }

        /*
         * Subquery menghitung saldo kumulatif seluruh riwayat jurnal.
         *
         * Debit normal:
         * debit - credit
         *
         * Kredit normal:
         * credit - debit
         */
        $ledgerQuery = DB::table('journal_lines')
            ->join(
                'journal_entries',
                'journal_entries.id',
                '=',
                'journal_lines.journal_entry_id'
            )
            ->join(
                'accounts',
                'accounts.id',
                '=',
                'journal_lines.account_id'
            )
            ->where('journal_lines.account_id', $accountId)
            ->whereIn(
                'journal_entries.status',
                ['posted', 'reversed']
            )
            ->whereNotNull('journal_entries.posted_at')
            ->select([
                'journal_lines.id as journal_line_id',
                'journal_entries.journal_date',
                'journal_entries.id as journal_entry_id',
            ])
            ->selectRaw("
            SUM(
                CASE
                    WHEN accounts.normal_balance = 'debit'
                        THEN journal_lines.debit - journal_lines.credit
                    ELSE
                        journal_lines.credit - journal_lines.debit
                END
            ) OVER (
                ORDER BY
                    journal_entries.journal_date,
                    journal_entries.id,
                    journal_lines.id
                ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW
            ) AS running_balance
        ");

        /*
         * Filter ID dilakukan di query luar.
         *
         * Dengan demikian, Window Function tetap menghitung
         * seluruh riwayat sebelum hasil dibatasi ke halaman aktif.
         */
        $rows = DB::query()
            ->fromSub($ledgerQuery, 'ledger')
            ->whereIn('ledger.journal_line_id', $journalLineIds)
            ->get([
                'ledger.journal_line_id',
                'ledger.running_balance',
            ]);

        $balances = [];

        foreach ($rows as $row) {
            $balances[(int) $row->journal_line_id] =
                (string) $row->running_balance;
        }

        return $balances;
    }
}
