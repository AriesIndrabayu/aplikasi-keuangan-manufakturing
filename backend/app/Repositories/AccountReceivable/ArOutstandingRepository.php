<?php

declare(strict_types=1);

namespace App\Repositories\AccountReceivable;

use App\Repositories\AccountReceivable\Contracts\ArOutstandingRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use App\Repositories\AccountReceivable\Queries\ArOutstandingQuery;

class ArOutstandingRepository implements ArOutstandingRepositoryInterface
{
    public function __construct(
        protected ArOutstandingQuery $outstandingQuery
    ) {}
    /**
     * Subquery total alokasi dari receipt yang sudah posted.
     */
    private function allocationSubquery()
    {
        return DB::table('ar_receipt_allocations as a')
            ->join(
                'ar_receipts as r',
                'r.id',
                '=',
                'a.ar_receipt_id'
            )
            ->where('r.status', 'posted')
            ->select(
                'a.ar_invoice_id',
                DB::raw('SUM(a.allocated_amount) AS allocated_amount')
            )
            ->groupBy('a.ar_invoice_id');
    }

    /**
     * Query dasar outstanding invoice.
     */
    private function outstandingQuery(?int $customerId = null)
    {
        return $this->outstandingQuery->build();
    }

    /**
     * Daftar invoice yang masih memiliki outstanding.
     */
    public function paginate(
        int $perPage,
        array $filters = []
    ): LengthAwarePaginator {
        $query = $this->outstandingQuery(
            isset($filters['customer_id'])
                ? (int) $filters['customer_id']
                : null
        );

        $query->whereRaw(
            'i.total_amount > COALESCE(allocations.allocated_amount, 0)'
        );

        return $query
            ->when(
                $filters['search'] ?? null,
                fn ($query, $search) => $query->where(
                    'i.invoice_number',
                    'like',
                    "%{$search}%"
                )
            )
            ->orderBy('i.due_date')
            ->orderBy('i.id')
            ->paginate($perPage);
    }

    /**
     * Outstanding satu invoice.
     * Invoice lunas tetap dikembalikan dengan outstanding 0.
     */
    public function findInvoiceOutstanding(int $invoiceId): ?object
    {
        return $this->outstandingQuery()
            ->where('i.id', $invoiceId)
            ->first();
    }

    /**
     * Ringkasan outstanding.
     */
    public function getSummary(?int $customerId = null): object
    {
        $subquery = $this->outstandingQuery($customerId);

        return DB::query()
            ->fromSub($subquery, 'outstanding')
            ->selectRaw('COUNT(*) AS total_posted_invoices')
            ->selectRaw(
                'COALESCE(SUM(total_amount), 0) AS total_invoice_amount'
            )
            ->selectRaw(
                'COALESCE(SUM(allocated_amount), 0) AS total_allocated_amount'
            )
            ->selectRaw(
                'COALESCE(SUM(outstanding_amount), 0) AS total_outstanding_amount'
            )
            ->selectRaw(
                'CAST(
                    SUM(
                        CASE
                            WHEN outstanding_amount > 0 THEN 1
                            ELSE 0
                        END
                    ) AS UNSIGNED
                ) AS unpaid_invoice_count'
            )
            ->first();
    }
}
