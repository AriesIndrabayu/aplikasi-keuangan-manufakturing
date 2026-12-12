<?php

namespace App\Repositories\AccountPayable;

use App\Repositories\AccountPayable\Contracts\ApAgingRepositoryInterface;
use App\Repositories\AccountPayable\Queries\ApOutstandingQuery;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ApAgingRepository implements ApAgingRepositoryInterface
{
    public function __construct(
        protected ApOutstandingQuery $outstandingQuery
    ) {}

    /**
     * Query dasar outstanding bill.
     *
     * Hanya bill posted yang dihitung.
     * Alokasi hanya berasal dari payment posted.
     */
    private function outstandingQuery()
    {
        return $this->outstandingQuery->build();
    }

    /**
     * Query outstanding bill dengan informasi Aging.
     *
     * days_overdue dihitung dari:
     * as_of_date - due_date
     */
    private function agingQuery(string $asOfDate)
    {
        // Tanggal divalidasi dengan format Y-m-d di Controller.
        $dateLiteral = DB::connection()
            ->getPdo()
            ->quote($asOfDate);

        return DB::query()
            ->fromSub(
                $this->outstandingQuery(),
                'outstanding'
            )
            ->where('outstanding.outstanding_amount', '>', 0)
            ->select('outstanding.*')
            ->selectRaw("
                GREATEST(
                    DATEDIFF(
                        {$dateLiteral},
                        outstanding.due_date
                    ),
                    0
                ) AS days_overdue
            ")
            ->selectRaw("
                CASE
                    WHEN outstanding.due_date >= {$dateLiteral}
                        THEN 'not_due'

                    WHEN DATEDIFF(
                        {$dateLiteral},
                        outstanding.due_date
                    ) BETWEEN 1 AND 30
                        THEN '1_30_days'

                    WHEN DATEDIFF(
                        {$dateLiteral},
                        outstanding.due_date
                    ) BETWEEN 31 AND 60
                        THEN '31_60_days'

                    WHEN DATEDIFF(
                        {$dateLiteral},
                        outstanding.due_date
                    ) BETWEEN 61 AND 90
                        THEN '61_90_days'

                    ELSE 'over_90_days'
                END AS aging_bucket
            ");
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

            $query->where(function ($q) use ($search) {
                $q->where(
                    'bill_number',
                    'like',
                    "%{$search}%"
                );
            });
        }

        return $query;
    }

    /**
     * Daftar bill Aging dengan pagination.
     */
    public function paginate(
        string $asOfDate,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = $this->agingQuery($asOfDate);

        $this->applyFilters($query, $filters);

        return $query
            ->orderBy('days_overdue', 'desc')
            ->orderBy('due_date')
            ->orderBy('bill_id')
            ->paginate($perPage);
    }

    /**
     * Summary Aging berdasarkan seluruh data hasil filter.
     */
    public function getSummary(
        string $asOfDate,
        array $filters = []
    ): array {
        $query = $this->agingQuery($asOfDate);

        $this->applyFilters($query, $filters);

        $summary = DB::query()
            ->fromSub($query, 'aging')
            ->selectRaw('
                COUNT(*) AS total_bill,

                COALESCE(
                    SUM(outstanding_amount),
                    0
                ) AS total_outstanding,

                COALESCE(
                    SUM(
                        CASE
                            WHEN aging_bucket = ?
                            THEN outstanding_amount
                            ELSE 0
                        END
                    ),
                    0
                ) AS not_due,

                COALESCE(
                    SUM(
                        CASE
                            WHEN aging_bucket = ?
                            THEN outstanding_amount
                            ELSE 0
                        END
                    ),
                    0
                ) AS bucket_1_30_days,

                COALESCE(
                    SUM(
                        CASE
                            WHEN aging_bucket = ?
                            THEN outstanding_amount
                            ELSE 0
                        END
                    ),
                    0
                ) AS bucket_31_60_days,

                COALESCE(
                    SUM(
                        CASE
                            WHEN aging_bucket = ?
                            THEN outstanding_amount
                            ELSE 0
                        END
                    ),
                    0
                ) AS bucket_61_90_days,

                COALESCE(
                    SUM(
                        CASE
                            WHEN aging_bucket = ?
                            THEN outstanding_amount
                            ELSE 0
                        END
                    ),
                    0
                ) AS over_90_days
            ', [
                'not_due',
                '1_30_days',
                '31_60_days',
                '61_90_days',
                'over_90_days',
            ])
            ->first();

        return [
            'total_bill' => (int) $summary->total_bill,
            'total_outstanding' => $summary->total_outstanding,
            'not_due' => $summary->not_due,
            '1_30_days' => $summary->bucket_1_30_days,
            '31_60_days' => $summary->bucket_31_60_days,
            '61_90_days' => $summary->bucket_61_90_days,
            'over_90_days' => $summary->over_90_days,
        ];
    }
}
