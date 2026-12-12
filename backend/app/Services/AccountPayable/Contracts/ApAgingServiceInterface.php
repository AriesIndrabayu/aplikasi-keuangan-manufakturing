<?php

namespace App\Services\AccountPayable\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ApAgingServiceInterface
{
    /**
     * Mengambil daftar bill Aging.
     */
    public function paginate(
        string $asOfDate,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator;

    /**
     * Mengambil summary Aging.
     */
    public function getSummary(
        string $asOfDate,
        array $filters = []
    ): array;
}
