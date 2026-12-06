<?php

namespace App\Services\AccountReceivable\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ArAgingServiceInterface
{
    /**
     * Mengambil daftar invoice Aging.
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
