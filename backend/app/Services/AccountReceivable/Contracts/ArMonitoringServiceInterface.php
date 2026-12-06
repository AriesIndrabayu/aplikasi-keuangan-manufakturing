<?php

namespace App\Services\AccountReceivable\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ArMonitoringServiceInterface
{
    public function paginate(
        string $asOfDate,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator;

    public function getSummary(
        string $asOfDate,
        array $filters = []
    ): array;
}
