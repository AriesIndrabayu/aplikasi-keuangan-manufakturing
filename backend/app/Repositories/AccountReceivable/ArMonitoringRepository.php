<?php

namespace App\Repositories\AccountReceivable;

use App\Repositories\AccountReceivable\Contracts\ArMonitoringRepositoryInterface;
use App\Repositories\AccountReceivable\Queries\ArOutstandingQuery;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ArMonitoringRepository implements ArMonitoringRepositoryInterface
{
    public function __construct(
        protected ArOutstandingQuery $outstandingQuery
    ) {}


    /**
     * Query monitoring berdasarkan saldo outstanding.
     *
     * Invoice lunas tetap disertakan.
     */
    private function monitoringQuery(string $asOfDate)
    {
        $dateLiteral = DB::connection()
            ->getPdo()
            ->quote($asOfDate);

        // Query tahap pertama: klasifikasi status.
        $classifiedQuery = DB::query()
            ->fromSub(
                $this->outstandingQuery->build(),
                'outstanding'
            )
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
                    WHEN outstanding.outstanding_amount <= 0
                        THEN 'paid'

                    WHEN outstanding.due_date > {$dateLiteral}
                        THEN 'not_due'

                    WHEN outstanding.due_date = {$dateLiteral}
                        THEN 'due_today'

                    ELSE 'overdue'
                END AS monitoring_status
            ");

        // Query tahap kedua: hasil klasifikasi menjadi
        // kolom yang dapat digunakan untuk filtering.
        return DB::query()
            ->fromSub($classifiedQuery, 'monitoring')
            ->select('monitoring.*');
    }


    /**
     * Terapkan filter monitoring.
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

        if (!empty($filters['monitoring_status'])) {
            $query->where(
                'monitoring_status',
                $filters['monitoring_status']
            );
        }

        return $query;
    }

    /**
     * Daftar monitoring dengan pagination.
     */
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
            ->orderBy('invoice_id')
            ->paginate($perPage);
    }

    /**
     * Summary kondisi piutang.
     *
     * Summary dihitung dari seluruh hasil filter,
     * bukan hanya halaman pagination.
     */
    public function getSummary(
        string $asOfDate,
        array $filters = []
    ): array {
        $query = $this->monitoringQuery($asOfDate);

        $this->applyFilters($query, $filters);

        $summary = DB::query()
            ->fromSub($query, 'monitoring')
            ->selectRaw("
                COUNT(*) AS total_posted_invoices,

                COALESCE(
                    SUM(total_amount),
                    0
                ) AS total_invoice_amount,

                COALESCE(
                    SUM(allocated_amount),
                    0
                ) AS total_allocated_amount,

                COALESCE(
                    SUM(outstanding_amount),
                    0
                ) AS total_outstanding_amount,

                SUM(
                    CASE
                        WHEN monitoring_status = 'paid'
                        THEN 1 ELSE 0
                    END
                ) AS paid_invoice_count,

                SUM(
                    CASE
                        WHEN monitoring_status = 'not_due'
                        THEN 1 ELSE 0
                    END
                ) AS not_due_invoice_count,

                SUM(
                    CASE
                        WHEN monitoring_status = 'due_today'
                        THEN 1 ELSE 0
                    END
                ) AS due_today_invoice_count,

                SUM(
                    CASE
                        WHEN monitoring_status = 'overdue'
                        THEN 1 ELSE 0
                    END
                ) AS overdue_invoice_count,

                COALESCE(
                    SUM(
                        CASE
                            WHEN monitoring_status = 'not_due'
                            THEN outstanding_amount ELSE 0
                        END
                    ),
                    0
                ) AS not_due_amount,

                COALESCE(
                    SUM(
                        CASE
                            WHEN monitoring_status = 'due_today'
                            THEN outstanding_amount ELSE 0
                        END
                    ),
                    0
                ) AS due_today_amount,

                COALESCE(
                    SUM(
                        CASE
                            WHEN monitoring_status = 'overdue'
                            THEN outstanding_amount ELSE 0
                        END
                    ),
                    0
                ) AS overdue_amount
            ")
            ->first();

        return [
            'total_posted_invoices' =>
                (int) $summary->total_posted_invoices,

            'total_invoice_amount' =>
                $summary->total_invoice_amount,

            'total_allocated_amount' =>
                $summary->total_allocated_amount,

            'total_outstanding_amount' =>
                $summary->total_outstanding_amount,

            'paid_invoice_count' =>
                (int) $summary->paid_invoice_count,

            'not_due_invoice_count' =>
                (int) $summary->not_due_invoice_count,

            'due_today_invoice_count' =>
                (int) $summary->due_today_invoice_count,

            'overdue_invoice_count' =>
                (int) $summary->overdue_invoice_count,

            'not_due_amount' =>
                $summary->not_due_amount,

            'due_today_amount' =>
                $summary->due_today_amount,

            'overdue_amount' =>
                $summary->overdue_amount,
        ];
    }
}
