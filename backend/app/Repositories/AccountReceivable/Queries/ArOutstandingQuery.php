<?php

namespace App\Repositories\AccountReceivable\Queries;

use Illuminate\Support\Facades\DB;

class ArOutstandingQuery
{
    /**
     * Query dasar seluruh invoice posted beserta
     * total alokasi receipt yang sudah posted.
     *
     * Invoice lunas tetap disertakan.
     */
    public function build()
    {
        $allocations = DB::table('ar_receipt_allocations as a')
            ->join(
                'ar_receipts as r',
                'r.id',
                '=',
                'a.ar_receipt_id'
            )
            ->where('r.status', 'posted')
            ->groupBy('a.ar_invoice_id')
            ->selectRaw('
                a.ar_invoice_id,
                SUM(a.allocated_amount) AS allocated_amount
            ');

        return DB::table('ar_invoices as i')
            ->leftJoinSub(
                $allocations,
                'allocations',
                function ($join) {
                    $join->on(
                        'allocations.ar_invoice_id',
                        '=',
                        'i.id'
                    );
                }
            )
            ->where('i.status', 'posted')
            ->select([
                'i.id as invoice_id',
                'i.customer_id',
                'i.invoice_number',
                'i.invoice_date',
                'i.due_date',
                'i.total_amount',
            ])
            ->selectRaw('
                COALESCE(
                    allocations.allocated_amount,
                    0
                ) AS allocated_amount
            ')
            ->selectRaw('
                GREATEST(
                    i.total_amount -
                    COALESCE(allocations.allocated_amount, 0),
                    0
                ) AS outstanding_amount
            ');
    }
}
