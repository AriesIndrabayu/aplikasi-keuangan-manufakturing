<?php

namespace App\Repositories\AccountReceivable\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ArMonitoringRepositoryInterface
{
    /**
     * Daftar monitoring invoice.
     */
    public function paginate(
        string $asOfDate,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator;

    /**
     * Summary kondisi piutang.
     */
    public function getSummary(
        string $asOfDate,
        array $filters = []
    ): array;
}
