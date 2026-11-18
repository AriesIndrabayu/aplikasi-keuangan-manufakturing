<?php

declare(strict_types=1);

namespace App\Repositories\CashManagement;

use App\Models\CashBankAccount;
use App\Repositories\CashManagement\Contracts\CashBankBalanceRepositoryInterface;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CashBankBalanceRepository implements CashBankBalanceRepositoryInterface
{
    /**
     * Mengambil saldo rekening Kas/Bank berdasarkan rentang tanggal.
     *
     * Perhitungan:
     * - Saldo awal = debit sebelum tanggal awal - kredit sebelum tanggal awal.
     * - Debit periode = total debit selama periode.
     * - Kredit periode = total kredit selama periode.
     * - Saldo akhir = saldo awal + debit periode - kredit periode.
     *
     * Jurnal yang dihitung adalah posted dan reversed.
     */
    public function getBalances(
        string $dateFrom,
        string $dateTo
    ): Collection {
        // 1. Agregasi jurnal per COA.
        $journalBalances = DB::table('journal_lines as jl')
            ->join(
                'journal_entries as je',
                'je.id',
                '=',
                'jl.journal_entry_id'
            )
            ->whereIn('je.status', ['posted', 'reversed'])
            ->where('je.journal_date', '<=', $dateTo)
            ->select('jl.account_id')
            ->selectRaw(
                'SUM(
                    CASE
                        WHEN je.journal_date < ?
                        THEN jl.debit
                        ELSE 0
                    END
                ) AS opening_debit',
                [$dateFrom]
            )
            ->selectRaw(
                'SUM(
                    CASE
                        WHEN je.journal_date < ?
                        THEN jl.credit
                        ELSE 0
                    END
                ) AS opening_credit',
                [$dateFrom]
            )
            ->selectRaw(
                'SUM(
                    CASE
                        WHEN je.journal_date >= ?
                        THEN jl.debit
                        ELSE 0
                    END
                ) AS period_debit',
                [$dateFrom]
            )
            ->selectRaw(
                'SUM(
                    CASE
                        WHEN je.journal_date >= ?
                        THEN jl.credit
                        ELSE 0
                    END
                ) AS period_credit',
                [$dateFrom]
            )
            ->groupBy('jl.account_id');

        // 2. Ambil rekening Kas/Bank dan hubungkan
        //    dengan hasil agregasi jurnal.
        return CashBankAccount::query()
            ->join(
                'accounts as a',
                'a.id',
                '=',
                'cash_bank_accounts.account_id'
            )
            ->leftJoinSub(
                $journalBalances,
                'jb',
                function (JoinClause $join) {
                    $join->on(
                        'jb.account_id',
                        '=',
                        'cash_bank_accounts.account_id'
                    );
                }
            )
            ->where('cash_bank_accounts.is_active', true)
            ->where('a.is_active', true)
            ->whereNull('a.deleted_at')
            ->select([
                'cash_bank_accounts.id as cash_bank_account_id',
                'cash_bank_accounts.code as account_code',
                'cash_bank_accounts.name as account_name',
                'cash_bank_accounts.account_category',
                'cash_bank_accounts.account_id as coa_id',
                'a.code as coa_code',
                'a.name as coa_name',
            ])
            ->selectRaw(
                'COALESCE(jb.opening_debit, 0) AS opening_debit'
            )
            ->selectRaw(
                'COALESCE(jb.opening_credit, 0) AS opening_credit'
            )
            ->selectRaw(
                'COALESCE(jb.period_debit, 0) AS period_debit'
            )
            ->selectRaw(
                'COALESCE(jb.period_credit, 0) AS period_credit'
            )
            ->selectRaw(
                'COALESCE(jb.opening_debit, 0)
                 - COALESCE(jb.opening_credit, 0)
                 AS opening_balance'
            )
            ->selectRaw(
                'COALESCE(jb.period_debit, 0)
                 - COALESCE(jb.period_credit, 0)
                 AS net_movement'
            )
            ->selectRaw(
                '(COALESCE(jb.opening_debit, 0)
                 - COALESCE(jb.opening_credit, 0))
                 +
                 (COALESCE(jb.period_debit, 0)
                 - COALESCE(jb.period_credit, 0))
                 AS closing_balance'
            )
            ->orderBy('cash_bank_accounts.code')
            ->get();
    }
}
