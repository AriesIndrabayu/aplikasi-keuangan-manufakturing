<?php

namespace App\Repositories\AccountPayable;

use App\Repositories\AccountPayable\Contracts\ApMonitoringRepositoryInterface;
use App\Repositories\AccountPayable\Queries\ApOutstandingQuery;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ApMonitoringRepository implements ApMonitoringRepositoryInterface
{
    public function __construct(
        protected ApOutstandingQuery $outstandingQuery
    ) {}

    private function monitoringQuery(string $asOfDate)
    {
        $dateLiteral = DB::connection()->getPdo()->quote($asOfDate);

        $classifiedQuery = DB::query()
            ->fromSub(
                $this->outstandingQuery->build(),
                'outstanding'
            )
            ->select('outstanding.*')
            ->selectRaw("
                CASE
                    WHEN outstanding.outstanding_amount <= 0 THEN 0
                    ELSE GREATEST(
                        DATEDIFF({$dateLiteral}, outstanding.due_date),
                        0
                    )
                END AS days_overdue
            ")
            ->selectRaw("
                CASE
                    WHEN outstanding.outstanding_amount <= 0
                        THEN 'paid'
                    WHEN outstanding.due_date > {$dateLiteral}
                        THEN 'not_due'
                    WHEN outstanding.due_date = {$dateLiteral}
                        THEN 'due_today'
                    ELSE 'overdue'
                END AS monitoring_status
            ");

        return DB::query()
            ->fromSub($classifiedQuery, 'monitoring')
            ->select('monitoring.*');
    }

    private function applyFilters($query, array $filters): void
    {
        if (!empty($filters['vendor_id'])) {
            $query->where(
                'vendor_id',
                $filters['vendor_id']
            );
        }

        if (!empty($filters['search'])) {
            $query->where(
                'bill_number',
                'like',
                '%' . $filters['search'] . '%'
            );
        }

        if (!empty($filters['monitoring_status'])) {
            $query->where(
                'monitoring_status',
                $filters['monitoring_status']
            );
        }
    }

    public function paginate(
        string $asOfDate,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = $this->monitoringQuery($asOfDate);

        $this->applyFilters($query, $filters);

        return $query
            ->orderByRaw("
                CASE monitoring_status
                    WHEN 'overdue' THEN 1
                    WHEN 'due_today' THEN 2
                    WHEN 'not_due' THEN 3
                    WHEN 'paid' THEN 4
                    ELSE 5
                END
            ")
            ->orderBy('days_overdue', 'desc')
            ->orderBy('due_date')
            ->orderBy('bill_id')
            ->paginate($perPage);
    }

    public function getSummary(
        string $asOfDate,
        array $filters = []
    ): array {
        $query = $this->monitoringQuery($asOfDate);

        $this->applyFilters($query, $filters);

        $summary = DB::query()
            ->fromSub($query, 'monitoring')
            ->selectRaw("
                COUNT(*) AS total_posted_bills,
                COALESCE(SUM(total_amount), 0) AS total_bill_amount,
                COALESCE(SUM(allocated_amount), 0) AS total_allocated_amount,
                COALESCE(SUM(outstanding_amount), 0) AS total_outstanding_amount,

                SUM(
                    CASE WHEN monitoring_status = 'paid'
                    THEN 1 ELSE 0 END
                ) AS paid_bill_count,

                SUM(
                    CASE WHEN monitoring_status = 'not_due'
                    THEN 1 ELSE 0 END
                ) AS not_due_bill_count,

                SUM(
                    CASE WHEN monitoring_status = 'due_today'
                    THEN 1 ELSE 0 END
                ) AS due_today_bill_count,

                SUM(
                    CASE WHEN monitoring_status = 'overdue'
                    THEN 1 ELSE 0 END
                ) AS overdue_bill_count,

                COALESCE(
                    SUM(
                        CASE WHEN monitoring_status = 'not_due'
                        THEN outstanding_amount ELSE 0 END
                    ),
                    0
                ) AS not_due_amount,

                COALESCE(
                    SUM(
                        CASE WHEN monitoring_status = 'due_today'
                        THEN outstanding_amount ELSE 0 END
                    ),
                    0
                ) AS due_today_amount,

                COALESCE(
                    SUM(
                        CASE WHEN monitoring_status = 'overdue'
                        THEN outstanding_amount ELSE 0 END
                    ),
                    0
                ) AS overdue_amount
            ")
            ->first();

        return [
            'total_posted_bills' => (int) $summary->total_posted_bills,
            'total_bill_amount' => $summary->total_bill_amount,
            'total_allocated_amount' => $summary->total_allocated_amount,
            'total_outstanding_amount' => $summary->total_outstanding_amount,
            'paid_bill_count' => (int) $summary->paid_bill_count,
            'not_due_bill_count' => (int) $summary->not_due_bill_count,
            'due_today_bill_count' => (int) $summary->due_today_bill_count,
            'overdue_bill_count' => (int) $summary->overdue_bill_count,
            'not_due_amount' => $summary->not_due_amount,
            'due_today_amount' => $summary->due_today_amount,
            'overdue_amount' => $summary->overdue_amount,
        ];
    }
}
