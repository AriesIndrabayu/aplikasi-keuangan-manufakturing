<?php

declare(strict_types=1);

namespace App\Repositories\AccountPayable;

use App\Repositories\AccountPayable\Contracts\ApOutstandingRepositoryInterface;
use App\Repositories\AccountPayable\Queries\ApOutstandingQuery;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ApOutstandingRepository implements ApOutstandingRepositoryInterface
{
    public function __construct(
        protected ApOutstandingQuery $outstandingQuery
    ) {}

    /**
     * Query dasar seluruh AP Bill posted.
     *
     * Bill lunas tetap disertakan dengan outstanding 0.
     */
    private function outstandingQuery()
    {
        return $this->outstandingQuery->build();
    }

    /**
     * Menerapkan filter vendor dan pencarian nomor bill.
     */
    private function applyFilters($query, array $filters)
    {
        if (!empty($filters['vendor_id'])) {
            $query->where(
                'vendor_id',
                $filters['vendor_id']
            );
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];

            $query->where(
                'bill_number',
                'like',
                "%{$search}%"
            );
        }

        return $query;
    }

    /**
     * Daftar seluruh AP Bill posted dengan pagination.
     */
    public function paginate(
        int $perPage,
        array $filters = []
    ): LengthAwarePaginator {
        $query = $this->outstandingQuery();

        $this->applyFilters($query, $filters);

        return $query
            ->orderBy('due_date')
            ->orderBy('bill_id')
            ->paginate($perPage);
    }


    /**
     * Ringkasan outstanding AP Bill berdasarkan filter.
     */
    public function getSummary(array $filters = []): object
    {
        $query = $this->outstandingQuery();

        $this->applyFilters($query, $filters);

        return DB::query()
            ->fromSub($query, 'outstanding')
            ->selectRaw('COUNT(*) AS total_posted_bills')
            ->selectRaw('
                COALESCE(
                    SUM(total_amount),
                    0
                ) AS total_bill_amount
            ')
            ->selectRaw('
                COALESCE(
                    SUM(allocated_amount),
                    0
                ) AS total_allocated_amount
            ')
            ->selectRaw('
                COALESCE(
                    SUM(outstanding_amount),
                    0
                ) AS total_outstanding_amount
            ')
            ->selectRaw('
                CAST(
                    SUM(
                        CASE
                            WHEN outstanding_amount > 0
                            THEN 1
                            ELSE 0
                        END
                    ) AS UNSIGNED
                ) AS unpaid_bill_count
            ')
            ->first();
    }

}
