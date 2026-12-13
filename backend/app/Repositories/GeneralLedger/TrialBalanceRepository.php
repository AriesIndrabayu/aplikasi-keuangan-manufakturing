<?php

namespace App\Repositories\GeneralLedger;

use App\Repositories\GeneralLedger\Contracts\TrialBalanceRepositoryInterface;
use Illuminate\Support\Facades\DB;

class TrialBalanceRepository implements TrialBalanceRepositoryInterface
{
    /**
     * Mengambil data neraca saldo berdasarkan periode laporan.
     *
     * Akun yang ditampilkan:
     * - Akun COA level 4 yang aktif, termasuk tanpa transaksi.
     * - Akun COA level 4 yang tidak aktif tetapi memiliki riwayat jurnal.
     * - Akun COA level 4 yang sudah dihapus tetapi memiliki riwayat jurnal.
     *
     * Jurnal yang diperhitungkan adalah posted dan reversed
     * yang memiliki posted_at.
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
        $rows = DB::table('accounts as a')
            ->leftJoin('journal_lines as jl', 'jl.account_id', '=', 'a.id')
            ->leftJoin('journal_entries as je', function ($join) use ($dateTo) {
                $join->on('je.id', '=', 'jl.journal_entry_id')
                    ->whereIn('je.status', ['posted', 'reversed'])
                    ->whereNotNull('je.posted_at')
                    ->where('je.journal_date', '<=', $dateTo);
            })
            ->whereRaw('a.code REGEXP ?', ['^[1-5][1-9]{3}$'])
            ->where(function ($query) {
                $query->whereNull('a.deleted_at')
                    ->orWhereNotNull('je.id');
            })
            ->where(function ($query) {
                $query->where('a.is_active', true)
                    ->orWhereNotNull('je.id');
            })
            ->groupBy(
                'a.id',
                'a.code',
                'a.name',
                'a.account_type',
                'a.normal_balance'
            )
            ->orderBy('a.code')
            ->select([
                'a.id as account_id',
                'a.code as account_code',
                'a.name as account_name',
                'a.account_type',
                'a.normal_balance',
            ])
            ->selectRaw("
                COALESCE(
                    SUM(
                        CASE
                            WHEN je.journal_date < ?
                                THEN jl.debit
                            ELSE 0
                        END
                    ),
                    0
                ) AS opening_total_debit,

                COALESCE(
                    SUM(
                        CASE
                            WHEN je.journal_date < ?
                                THEN jl.credit
                            ELSE 0
                        END
                    ),
                    0
                ) AS opening_total_credit,

                COALESCE(
                    SUM(
                        CASE
                            WHEN je.journal_date BETWEEN ? AND ?
                                THEN jl.debit
                            ELSE 0
                        END
                    ),
                    0
                ) AS movement_debit,

                COALESCE(
                    SUM(
                        CASE
                            WHEN je.journal_date BETWEEN ? AND ?
                                THEN jl.credit
                            ELSE 0
                        END
                    ),
                    0
                ) AS movement_credit
            ", [
                $dateFrom,
                $dateFrom,
                $dateFrom,
                $dateTo,
                $dateFrom,
                $dateTo,
            ])
            ->get();

        $result = [];

        foreach ($rows as $row) {
            $openingNet = bcsub(
                (string) $row->opening_total_debit,
                (string) $row->opening_total_credit,
                2
            );

            $movementDebit = (string) $row->movement_debit;
            $movementCredit = (string) $row->movement_credit;

            $endingNet = bcadd(
                $openingNet,
                bcsub($movementDebit, $movementCredit, 2),
                2
            );

            $result[] = [
                'account_id' => (int) $row->account_id,
                'account_code' => $row->account_code,
                'account_name' => $row->account_name,
                'account_type' => $row->account_type,
                'normal_balance' => $row->normal_balance,
                'opening_debit' => bccomp($openingNet, '0', 2) > 0
                    ? $openingNet
                    : '0.00',
                'opening_credit' => bccomp($openingNet, '0', 2) < 0
                    ? bcsub('0', $openingNet, 2)
                    : '0.00',
                'movement_debit' => $movementDebit,
                'movement_credit' => $movementCredit,
                'ending_debit' => bccomp($endingNet, '0', 2) > 0
                    ? $endingNet
                    : '0.00',
                'ending_credit' => bccomp($endingNet, '0', 2) < 0
                    ? bcsub('0', $endingNet, 2)
                    : '0.00',
            ];
        }

        return $result;
    }
}
