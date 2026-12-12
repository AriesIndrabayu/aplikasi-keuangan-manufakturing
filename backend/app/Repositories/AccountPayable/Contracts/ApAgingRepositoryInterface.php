<?php

namespace App\Repositories\AccountPayable\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ApAgingRepositoryInterface
{
    /**
     * Mengambil daftar outstanding bill beserta
     * kategori Aging berdasarkan as_of_date.
     */
    public function paginate(
        string $asOfDate,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator;

    /**
     * Mengambil summary outstanding berdasarkan
     * lima bucket Aging.
     */
    public function getSummary(
        string $asOfDate,
        array $filters = []
    ): array;
}
