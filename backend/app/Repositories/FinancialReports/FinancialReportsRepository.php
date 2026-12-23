<?php

declare(strict_types=1);

namespace App\Repositories\FinancialReports;

use App\Repositories\FinancialReports\Contracts\FinancialReportsRepositoryInterface;
use Illuminate\Support\Facades\DB;

class FinancialReportsRepository implements FinancialReportsRepositoryInterface
{

    public function getBalanceSheet(string $asOfDate): array
    {
        // 1. Identifikasi Fiscal Year yang mencakup tanggal neraca.
        $fiscalYear = DB::table('fiscal_years')
            ->whereNull('deleted_at')
            ->whereDate('start_date', '<=', $asOfDate)
            ->whereDate('end_date', '>=', $asOfDate)
            ->first();

        if ($fiscalYear === null) {
            throw new \RuntimeException(
                "Fiscal Year tidak ditemukan untuk tanggal {$asOfDate}."
            );
        }

        // 2. Ambil saldo akun Asset, Liability, dan Equity.
        $balanceSheet = DB::table('accounts')
            ->join(
                'journal_lines',
                'journal_lines.account_id',
                '=',
                'accounts.id'
            )
            ->join(
                'journal_entries',
                'journal_entries.id',
                '=',
                'journal_lines.journal_entry_id'
            )
            ->whereIn('accounts.account_type', [
                'asset',
                'liability',
                'equity',
            ])
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('accounts as child_accounts')
                    ->whereColumn(
                        'child_accounts.parent_id',
                        'accounts.id'
                    );
            })
            ->whereIn('journal_entries.status', ['posted', 'reversed'])
            ->whereNotNull('journal_entries.posted_at')
            ->whereDate('journal_entries.journal_date', '<=', $asOfDate)
            ->select([
                'accounts.id as account_id',
                'accounts.parent_id',
                'accounts.code as account_code',
                'accounts.name as account_name',
                'accounts.account_type',
                'accounts.normal_balance',
                'accounts.report_mapping',
            ])
            ->selectRaw('SUM(journal_lines.debit) as total_debit')
            ->selectRaw('SUM(journal_lines.credit) as total_credit')
            ->selectRaw(
                "CASE
                    WHEN accounts.normal_balance = 'debit'
                    THEN SUM(journal_lines.debit) - SUM(journal_lines.credit)
                    ELSE SUM(journal_lines.credit) - SUM(journal_lines.debit)
                END as balance"
            )
            ->groupBy(
                'accounts.id',
                'accounts.parent_id',
                'accounts.code',
                'accounts.name',
                'accounts.account_type',
                'accounts.normal_balance',
                'accounts.report_mapping'
            )
            ->orderBy('accounts.code')
            ->get()
            ->all();

        // 3. Hitung laba/rugi berjalan sejak awal Fiscal Year.
        $earnings = DB::table('accounts as a')
            ->join('journal_lines as jl', 'jl.account_id', '=', 'a.id')
            ->join('journal_entries as je', 'je.id', '=', 'jl.journal_entry_id')
            ->whereIn('a.account_type', ['revenue', 'expense'])
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('accounts as child_accounts')
                    ->whereColumn('child_accounts.parent_id', 'a.id');
            })
            ->whereIn('je.status', ['posted', 'reversed'])
            ->whereNotNull('je.posted_at')
            ->whereDate('je.journal_date', '>=', $fiscalYear->start_date)
            ->whereDate('je.journal_date', '<=', $asOfDate)
            ->selectRaw(
                'COALESCE(
                    SUM(jl.credit - jl.debit),
                    0
                ) as current_year_earnings'
            )
            ->value('current_year_earnings');

        $currentYearEarnings = (float) $earnings;

        // 4. Tambahkan laba/rugi berjalan sebagai bagian Equity.
        $balanceSheet[] = (object) [
            'account_id' => null,
            'parent_id' => null,
            'account_code' => 'CURRENT_YEAR_EARNINGS',
            'account_name' => 'Laba (Rugi) Tahun Berjalan',
            'account_type' => 'equity',
            'normal_balance' => 'credit',
            'report_mapping' => null,
            'total_debit' => max(-$currentYearEarnings, 0),
            'total_credit' => max($currentYearEarnings, 0),
            'balance' => $currentYearEarnings,
        ];

        return $balanceSheet;
    }


    public function getIncomeStatement(
        string $dateFrom,
        string $dateTo
    ): array {
        return DB::table('accounts')
            ->join('journal_lines', 'journal_lines.account_id', '=', 'accounts.id')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->whereIn('accounts.account_type', ['revenue', 'expense'])
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('accounts as child_accounts')
                    ->whereColumn('child_accounts.parent_id', 'accounts.id');
            })
            ->whereIn('journal_entries.status', ['posted', 'reversed'])
            ->whereNotNull('journal_entries.posted_at')
            ->whereDate('journal_entries.journal_date', '>=', $dateFrom)
            ->whereDate('journal_entries.journal_date', '<=', $dateTo)
            ->select([
                'accounts.id as account_id',
                'accounts.parent_id',
                'accounts.code as account_code',
                'accounts.name as account_name',
                'accounts.account_type',
                'accounts.normal_balance',
                'accounts.report_mapping',
            ])
            ->selectRaw('SUM(journal_lines.debit) as total_debit')
            ->selectRaw('SUM(journal_lines.credit) as total_credit')
            ->selectRaw(
                "CASE
                    WHEN accounts.normal_balance = 'credit'
                    THEN SUM(journal_lines.credit) - SUM(journal_lines.debit)
                    ELSE SUM(journal_lines.debit) - SUM(journal_lines.credit)
                END as balance"
            )
            ->groupBy(
                'accounts.id',
                'accounts.parent_id',
                'accounts.code',
                'accounts.name',
                'accounts.account_type',
                'accounts.normal_balance',
                'accounts.report_mapping'
            )
            ->orderBy('accounts.code')
            ->get()
            ->toArray();
    }


    public function getCashSummary(
        string $dateFrom,
        string $dateTo
    ): array {
        /*
        * Identifikasi jurnal manual yang melibatkan akun kas/bank
        * pada sisi debit sekaligus kredit.
        *
        * Jurnal tersebut diperlakukan sebagai transfer internal,
        * bukan Cash In dan Cash Out eksternal.
        */
        $manualCashTransfers = DB::table('journal_lines as m_jl')
            ->join(
                'cash_bank_accounts as m_cba',
                'm_cba.account_id',
                '=',
                'm_jl.account_id'
            )
            ->select('m_jl.journal_entry_id')
            ->groupBy('m_jl.journal_entry_id')
            ->havingRaw('SUM(m_jl.debit) > 0')
            ->havingRaw('SUM(m_jl.credit) > 0');

        /*
        * Ringkasan jurnal per akun kas/bank.
        */
        $journalSummary = DB::table('journal_lines as jl')
            ->join(
                'journal_entries as je',
                'je.id',
                '=',
                'jl.journal_entry_id'
            )
            ->join(
                'accounts as coa',
                'coa.id',
                '=',
                'jl.account_id'
            )
            ->leftJoin(
                'journal_entries as original',
                'original.id',
                '=',
                'je.reversal_of_id'
            )
            ->leftJoinSub(
                $manualCashTransfers,
                'manual_transfer',
                'manual_transfer.journal_entry_id',
                '=',
                'je.id'
            )
            ->whereIn('je.status', ['posted', 'reversed'])
            ->whereNotNull('je.posted_at')
            ->whereDate('je.journal_date', '<=', $dateTo)
            ->select('jl.account_id')

            // Saldo awal sebelum periode laporan.
            ->selectRaw(
                "SUM(
                    CASE
                        WHEN je.journal_date < ?
                        THEN CASE
                            WHEN coa.normal_balance = 'debit'
                            THEN jl.debit - jl.credit
                            ELSE jl.credit - jl.debit
                        END
                        ELSE 0
                    END
                ) as opening_balance",
                [$dateFrom]
            )

            // Total pergerakan saldo selama periode.
            ->selectRaw(
                "SUM(
                    CASE
                        WHEN je.journal_date >= ?
                            AND je.journal_date <= ?
                        THEN CASE
                            WHEN coa.normal_balance = 'debit'
                            THEN jl.debit - jl.credit
                            ELSE jl.credit - jl.debit
                        END
                        ELSE 0
                    END
                ) as period_movement",
                [$dateFrom, $dateTo]
            )

            /*
            * Cash In:
            * - cash_bank_transaction
            * - ar_receipt
            * - manual
            * - manual_journal
            *
            * Reversal mengurangi Cash In apabila jurnal asal
            * merupakan transaksi Cash In.
            */
            ->selectRaw(
                "SUM(
                    CASE
                        WHEN je.journal_date >= ?
                            AND je.journal_date <= ?
                            AND COALESCE(
                                original.source_type,
                                je.source_type
                            ) IN (
                                'cash_bank_transaction',
                                'ar_receipt',
                                'manual',
                                'manual_journal'
                            )
                            AND manual_transfer.journal_entry_id IS NULL
                        THEN
                            CASE
                                WHEN je.reversal_of_id IS NOT NULL
                                THEN -CASE
                                    WHEN coa.normal_balance = 'debit'
                                    THEN jl.credit
                                    ELSE jl.debit
                                END
                                ELSE CASE
                                    WHEN coa.normal_balance = 'debit'
                                    THEN jl.debit
                                    ELSE jl.credit
                                END
                            END
                        ELSE 0
                    END
                ) as cash_in",
                [$dateFrom, $dateTo]
            )

            /*
            * Cash Out:
            * - cash_bank_transaction
            * - manual
            * - manual_journal
            *
            * Reversal mengurangi Cash Out apabila jurnal asal
            * merupakan transaksi Cash Out.
            */
            ->selectRaw(
                "SUM(
                    CASE
                        WHEN je.journal_date >= ?
                            AND je.journal_date <= ?
                            AND COALESCE(
                                original.source_type,
                                je.source_type
                            ) IN (
                                'cash_bank_transaction',
                                'manual',
                                'manual_journal'
                            )
                            AND manual_transfer.journal_entry_id IS NULL
                        THEN
                            CASE
                                WHEN je.reversal_of_id IS NOT NULL
                                THEN -CASE
                                    WHEN coa.normal_balance = 'debit'
                                    THEN jl.debit
                                    ELSE jl.credit
                                END
                                ELSE CASE
                                    WHEN coa.normal_balance = 'debit'
                                    THEN jl.credit
                                    ELSE jl.debit
                                END
                            END
                        ELSE 0
                    END
                ) as cash_out",
                [$dateFrom, $dateTo]
            )

            /*
            * Transfer In:
            * - cash_bank_transfer
            * - manual/manual_journal yang memiliki
            *   pergerakan debit dan kredit akun kas/bank.
            *
            * Reversal mengurangi Transfer In.
            */
            ->selectRaw(
                "SUM(
                    CASE
                        WHEN je.journal_date >= ?
                            AND je.journal_date <= ?
                            AND (
                                COALESCE(
                                    original.source_type,
                                    je.source_type
                                ) IN (
                                    'cash_bank_transfer'
                                )
                                OR (
                                    COALESCE(
                                        original.source_type,
                                        je.source_type
                                    ) IN (
                                        'manual',
                                        'manual_journal'
                                    )
                                    AND manual_transfer.journal_entry_id IS NOT NULL
                                )
                            )
                        THEN
                            CASE
                                WHEN je.reversal_of_id IS NOT NULL
                                THEN -CASE
                                    WHEN coa.normal_balance = 'debit'
                                    THEN jl.credit
                                    ELSE jl.debit
                                END
                                ELSE CASE
                                    WHEN coa.normal_balance = 'debit'
                                    THEN jl.debit
                                    ELSE jl.credit
                                END
                            END
                        ELSE 0
                    END
                ) as transfer_in",
                [$dateFrom, $dateTo]
            )

            /*
            * Transfer Out:
            * - cash_bank_transfer
            * - manual/manual_journal yang memiliki
            *   pergerakan debit dan kredit akun kas/bank.
            *
            * Reversal mengurangi Transfer Out.
            */
            ->selectRaw(
                "SUM(
                    CASE
                        WHEN je.journal_date >= ?
                            AND je.journal_date <= ?
                            AND (
                                COALESCE(
                                    original.source_type,
                                    je.source_type
                                ) IN (
                                    'cash_bank_transfer'
                                )
                                OR (
                                    COALESCE(
                                        original.source_type,
                                        je.source_type
                                    ) IN (
                                        'manual',
                                        'manual_journal'
                                    )
                                    AND manual_transfer.journal_entry_id IS NOT NULL
                                )
                            )
                        THEN
                            CASE
                                WHEN je.reversal_of_id IS NOT NULL
                                THEN -CASE
                                    WHEN coa.normal_balance = 'debit'
                                    THEN jl.debit
                                    ELSE jl.credit
                                END
                                ELSE CASE
                                    WHEN coa.normal_balance = 'debit'
                                    THEN jl.credit
                                    ELSE jl.debit
                                END
                            END
                        ELSE 0
                    END
                ) as transfer_out",
                [$dateFrom, $dateTo]
            )

            ->groupBy('jl.account_id');

        /*
        * Ambil daftar akun kas/bank dari master.
        */
        $accounts = DB::table('cash_bank_accounts as cba')
            ->join(
                'accounts as coa',
                'coa.id',
                '=',
                'cba.account_id'
            )
            ->leftJoinSub(
                $journalSummary,
                'summary',
                'summary.account_id',
                '=',
                'coa.id'
            )
            ->select([
                'cba.id as cash_bank_account_id',
                'cba.code as account_code',
                'cba.name as account_name',
                'cba.account_category',
                'cba.bank_name',
                'cba.account_number',
                'cba.is_active',
                'coa.id as coa_account_id',
                'coa.code as coa_code',
                'coa.name as coa_name',
            ])
            ->selectRaw(
                'COALESCE(summary.opening_balance, 0) as opening_balance'
            )
            ->selectRaw(
                'COALESCE(summary.cash_in, 0) as cash_in'
            )
            ->selectRaw(
                'COALESCE(summary.cash_out, 0) as cash_out'
            )
            ->selectRaw(
                'COALESCE(summary.transfer_in, 0) as transfer_in'
            )
            ->selectRaw(
                'COALESCE(summary.transfer_out, 0) as transfer_out'
            )
            ->selectRaw(
                'COALESCE(summary.period_movement, 0) as period_movement'
            )
            ->orderBy('cba.code')
            ->get();

        return $accounts->map(function ($account): array {
            $openingBalance = (float) $account->opening_balance;
            $periodMovement = (float) $account->period_movement;

            return [
                'cash_bank_account_id' => $account->cash_bank_account_id,
                'account_code' => $account->account_code,
                'account_name' => $account->account_name,
                'account_category' => $account->account_category,
                'bank_name' => $account->bank_name,
                'account_number' => $account->account_number,
                'is_active' => (bool) $account->is_active,
                'coa_account_id' => $account->coa_account_id,
                'coa_code' => $account->coa_code,
                'coa_name' => $account->coa_name,
                'opening_balance' => $openingBalance,
                'cash_in' => (float) $account->cash_in,
                'cash_out' => (float) $account->cash_out,
                'transfer_in' => (float) $account->transfer_in,
                'transfer_out' => (float) $account->transfer_out,
                'closing_balance' => $openingBalance + $periodMovement,
            ];
        })->toArray();
    }




    public function getChangesInEquity(
        string $dateFrom,
        string $dateTo
    ): array {
        /*
        * 1. Ambil mutasi seluruh akun ekuitas sampai tanggal akhir.
        * Saldo awal dihitung sebelum dateFrom.
        * Mutasi periode dihitung antara dateFrom dan dateTo.
        */
        $equitySummary = DB::table('journal_lines as jl')
            ->join(
                'journal_entries as je',
                'je.id',
                '=',
                'jl.journal_entry_id'
            )
            ->whereIn('je.status', ['posted', 'reversed'])
            ->whereNotNull('je.posted_at')
            ->whereDate('je.journal_date', '<=', $dateTo)
            ->select('jl.account_id')
            ->selectRaw(
                "SUM(
                    CASE
                        WHEN je.journal_date < ?
                        THEN jl.credit - jl.debit
                        ELSE 0
                    END
                ) as opening_balance",
                [$dateFrom]
            )
            ->selectRaw(
                "SUM(
                    CASE
                        WHEN je.journal_date >= ?
                            AND je.journal_date <= ?
                        THEN jl.credit - jl.debit
                        ELSE 0
                    END
                ) as period_movement",
                [$dateFrom, $dateTo]
            )
            ->selectRaw(
                "SUM(
                    CASE
                        WHEN je.journal_date >= ?
                            AND je.journal_date <= ?
                        THEN jl.debit
                        ELSE 0
                    END
                ) as total_debit",
                [$dateFrom, $dateTo]
            )
            ->selectRaw(
                "SUM(
                    CASE
                        WHEN je.journal_date >= ?
                            AND je.journal_date <= ?
                        THEN jl.credit
                        ELSE 0
                    END
                ) as total_credit",
                [$dateFrom, $dateTo]
            )
            ->groupBy('jl.account_id');

        /*
        * 2. Hitung laba/rugi periode dari akun Revenue dan Expense.
        *
        * Revenue = Credit - Debit
        * Expense = Debit - Credit
        * Net Profit/Loss = Revenue - Expense
        */
        $profitLoss = (float) DB::table('accounts as a')
            ->join('journal_lines as jl', 'jl.account_id', '=', 'a.id')
            ->join('journal_entries as je', 'je.id', '=', 'jl.journal_entry_id')
            ->whereIn('a.account_type', ['revenue', 'expense'])
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('accounts as child_accounts')
                    ->whereColumn('child_accounts.parent_id', 'a.id');
            })
            ->whereIn('je.status', ['posted', 'reversed'])
            ->whereNotNull('je.posted_at')
            ->whereDate('je.journal_date', '>=', $dateFrom)
            ->whereDate('je.journal_date', '<=', $dateTo)
            ->selectRaw(
                'COALESCE(
                    SUM(jl.credit - jl.debit),
                    0
                ) as net_profit_loss'
            )
            ->value('net_profit_loss');

        /*
        * 3. Periksa apakah laba/rugi sudah dipindahkan ke saldo laba.
        *
        * Jika mutasi bersih akun retained_earnings selama periode
        * sama dengan laba/rugi periode, jangan tambahkan laba/rugi
        * sintetis karena sudah tercermin dalam buku besar.
        */
        $retainedEarningsMovement = (float) DB::table('accounts as a')
            ->join('journal_lines as jl', 'jl.account_id', '=', 'a.id')
            ->join('journal_entries as je', 'je.id', '=', 'jl.journal_entry_id')
            ->where('a.account_type', 'equity')
            ->whereRaw(
                "JSON_UNQUOTE(
                    JSON_EXTRACT(a.report_mapping, '$.sub_section')
                ) = ?",
                ['retained_earnings']
            )
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('accounts as child_accounts')
                    ->whereColumn('child_accounts.parent_id', 'a.id');
            })
            ->whereIn('je.status', ['posted', 'reversed'])
            ->whereNotNull('je.posted_at')
            ->whereDate('je.journal_date', '>=', $dateFrom)
            ->whereDate('je.journal_date', '<=', $dateTo)
            ->selectRaw('COALESCE(SUM(jl.credit - jl.debit), 0) as movement')
            ->value('movement');

        $profitAlreadyTransferred = abs($profitLoss) > 0.01
            && abs(abs($retainedEarningsMovement) - abs($profitLoss)) <= 0.01;

        /*
        * 4. Ambil saldo masing-masing akun ekuitas.
        */
        $accounts = DB::table('accounts as a')
            ->leftJoinSub(
                $equitySummary,
                'summary',
                'summary.account_id',
                '=',
                'a.id'
            )
            ->where('a.account_type', 'equity')
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('accounts as child_accounts')
                    ->whereColumn('child_accounts.parent_id', 'a.id');
            })
            ->select([
                'a.id as account_id',
                'a.parent_id',
                'a.code as account_code',
                'a.name as account_name',
                'a.account_type',
                'a.normal_balance',
                'a.report_mapping',
            ])
            ->selectRaw(
                'COALESCE(summary.opening_balance, 0) as opening_balance'
            )
            ->selectRaw(
                'COALESCE(summary.total_debit, 0) as total_debit'
            )
            ->selectRaw(
                'COALESCE(summary.total_credit, 0) as total_credit'
            )
            ->selectRaw(
                'COALESCE(summary.period_movement, 0) as period_movement'
            )
            ->orderBy('a.code')
            ->get()
            ->map(function ($account): array {
                $openingBalance = (float) $account->opening_balance;
                $periodMovement = (float) $account->period_movement;

                return [
                    'account_id' => $account->account_id,
                    'parent_id' => $account->parent_id,
                    'account_code' => $account->account_code,
                    'account_name' => $account->account_name,
                    'account_type' => $account->account_type,
                    'normal_balance' => $account->normal_balance,
                    'report_mapping' => $account->report_mapping,
                    'opening_balance' => $openingBalance,
                    'total_debit' => (float) $account->total_debit,
                    'total_credit' => (float) $account->total_credit,
                    'period_movement' => $periodMovement,
                    'closing_balance' => $openingBalance + $periodMovement,
                ];
            })
            ->toArray();

        /*
        * 5. Tambahkan laba/rugi periode apabila belum dipindahkan
        * ke akun saldo laba melalui jurnal penutupan.
        */
        if (abs($profitLoss) > 0.01 && ! $profitAlreadyTransferred) {
            $accounts[] = [
                'account_id' => null,
                'parent_id' => null,
                'account_code' => 'NET-PROFIT-LOSS',
                'account_name' => 'LABA / RUGI PERIODE BERJALAN',
                'account_type' => 'equity',
                'normal_balance' => 'credit',
                'report_mapping' => json_encode([
                    'financial_statement' => 'changes_in_equity',
                    'section' => 'equity',
                    'sub_section' => 'current_period_profit_loss',
                ]),
                'opening_balance' => 0.0,
                'total_debit' => $profitLoss < 0
                    ? abs($profitLoss)
                    : 0.0,
                'total_credit' => $profitLoss > 0
                    ? $profitLoss
                    : 0.0,
                'period_movement' => $profitLoss,
                'closing_balance' => $profitLoss,
            ];
        }

        return $accounts;
    }



    public function getPostedTransactions(array $filters): array
    {
        $perPage = (int) ($filters['per_page'] ?? 15);

        return $this->postedTransactionsQuery($filters)
            ->paginate($perPage)
            ->toArray();
    }

    public function getPostedTransactionsForExport(array $filters): array
    {
        return $this->postedTransactionsQuery($filters)
            ->get()
            ->map(fn ($row): array => (array) $row)
            ->all();
    }

    private function postedTransactionsQuery(array $filters)
    {
        $query = DB::table('journal_lines')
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
            ->whereIn('journal_entries.status', ['posted', 'reversed'])
            ->whereNotNull('journal_entries.posted_at')
            ->select([
                'journal_entries.id as journal_entry_id',
                'journal_entries.journal_number',
                'journal_entries.journal_date',
                'journal_entries.source_type',
                'journal_entries.source_id',
                'journal_entries.description as journal_description',
                'journal_entries.status',
                'journal_entries.reversal_of_id',
                'journal_lines.id as journal_line_id',
                'journal_lines.account_id',
                'accounts.code as account_code',
                'accounts.name as account_name',
                'journal_lines.description as line_description',
                'journal_lines.debit',
                'journal_lines.credit',
            ]);

        if (! empty($filters['date_from'])) {
            $query->whereDate(
                'journal_entries.journal_date',
                '>=',
                $filters['date_from']
            );
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate(
                'journal_entries.journal_date',
                '<=',
                $filters['date_to']
            );
        }

        if (! empty($filters['account_id'])) {
            $query->where(
                'journal_lines.account_id',
                $filters['account_id']
            );
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];

            $query->where(function ($subQuery) use ($search): void {
                $subQuery
                    ->where('journal_entries.journal_number', 'like', "%{$search}%")
                    ->orWhere('journal_entries.description', 'like', "%{$search}%")
                    ->orWhere('accounts.code', 'like', "%{$search}%")
                    ->orWhere('accounts.name', 'like', "%{$search}%");
            });
        }

        return $query
            ->orderBy('journal_entries.journal_date')
            ->orderBy('journal_entries.id')
            ->orderBy('journal_lines.id');
    }
}
