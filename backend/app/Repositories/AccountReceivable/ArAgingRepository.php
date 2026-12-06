<?php

namespace App\Repositories\AccountReceivable;

use App\Repositories\AccountReceivable\Contracts\ArAgingRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use App\Repositories\AccountReceivable\Queries\ArOutstandingQuery;

class ArAgingRepository implements ArAgingRepositoryInterface
{
    public function __construct(
        protected ArOutstandingQuery $outstandingQuery
    ) {}
    /**
     * Mengambil total alokasi receipt yang sudah posted
     * untuk setiap invoice.
     */
    private function allocationSubquery()
    {
        return DB::table('ar_receipt_allocations as a')
            ->join('ar_receipts as r', 'r.id', '=', 'a.ar_receipt_id')
            ->where('r.status', 'posted')
            ->groupBy('a.ar_invoice_id')
            ->selectRaw('
                a.ar_invoice_id,
                SUM(a.allocated_amount) AS allocated_amount
            ');
    }

    /**
     * Query dasar outstanding invoice.
     *
     * Hanya invoice posted yang dihitung.
     * Alokasi hanya berasal dari receipt posted.
     */
    private function outstandingQuery()
    {
        return $this->outstandingQuery->build();
    }


    /**
     * Query outstanding dengan informasi Aging.
     *
     * days_overdue dihitung dari:
     * as_of_date - due_date
     */
    private function agingQuery(string $asOfDate)
    {
        // Escape tanggal menggunakan koneksi database.
        // Tanggal sudah divalidasi dengan format Y-m-d di Controller.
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
     * Menerapkan filter customer dan pencarian invoice.
     */
    private function applyFilters($query, array $filters)
    {
        if (!empty($filters['customer_id'])) {
            $query->where(
                'customer_id',
                $filters['customer_id']
            );
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];

            $query->where(function ($q) use ($search) {
                $q->where(
                    'invoice_number',
                    'like',
                    "%{$search}%"
                );
            });
        }

        return $query;
    }

    /**
     * Daftar invoice Aging dengan pagination.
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
            ->orderBy('invoice_id')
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
                COUNT(*) AS total_invoice,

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
            'total_invoice' => (int) $summary->total_invoice,
            'total_outstanding' => $summary->total_outstanding,
            'not_due' => $summary->not_due,
            '1_30_days' => $summary->bucket_1_30_days,
            '31_60_days' => $summary->bucket_31_60_days,
            '61_90_days' => $summary->bucket_61_90_days,
            'over_90_days' => $summary->over_90_days,
        ];
    }
}
