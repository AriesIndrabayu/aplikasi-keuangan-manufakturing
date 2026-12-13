<?php

namespace App\Repositories\AccountPayable\Queries;

use Illuminate\Support\Facades\DB;

class ApOutstandingQuery
{
    /**
     * Query dasar seluruh AP Bill berstatus posted
     * beserta total alokasi pembayaran yang sudah posted.
     *
     * AP Bill lunas tetap disertakan agar dapat digunakan
     * oleh fitur Monitoring.
     */
    public function build()
    {
        /**
         * Hanya alokasi dari pembayaran yang masih memiliki
         * transaksi kas/bank berstatus posted yang diperhitungkan.
         */
        $allocations = DB::table('ap_payment_allocations as a')
            ->join('ap_payments as p', 'p.id', '=', 'a.ap_payment_id')
            ->join(
                'cash_bank_transactions as cb',
                'cb.id',
                '=',
                'p.cash_bank_transaction_id'
            )
            ->where('p.status', 'posted')
            ->where('cb.status', 'posted')
            ->groupBy('a.ap_bill_id')
            ->selectRaw('
                a.ap_bill_id,
                SUM(a.allocated_amount) AS allocated_amount
            ');


        return DB::table('ap_bills as b')
            ->leftJoinSub(
                $allocations,
                'allocations',
                function ($join) {
                    $join->on(
                        'allocations.ap_bill_id',
                        '=',
                        'b.id'
                    );
                }
            )
            ->where('b.status', 'posted')
            ->select([
                'b.id as bill_id',
                'b.vendor_id',
                'b.bill_number',
                'b.bill_date',
                'b.due_date',
                'b.total_amount',
            ])
            ->selectRaw('
                COALESCE(
                    allocations.allocated_amount,
                    0
                ) AS allocated_amount
            ')
            ->selectRaw('
                GREATEST(
                    b.total_amount -
                    COALESCE(allocations.allocated_amount, 0),
                    0
                ) AS outstanding_amount
            ');
    }
}
