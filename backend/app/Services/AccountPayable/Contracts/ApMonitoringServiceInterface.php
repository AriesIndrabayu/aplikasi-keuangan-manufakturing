<?php

declare(strict_types=1);

namespace App\Services\AccountPayable\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ApMonitoringServiceInterface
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
