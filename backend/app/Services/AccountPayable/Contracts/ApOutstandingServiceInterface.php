<?php

declare(strict_types=1);

namespace App\Services\AccountPayable\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ApOutstandingServiceInterface
{
    /**
     * Mengambil daftar AP Bill beserta informasi outstanding.
     */
    public function paginate(
        int $perPage,
        array $filters = []
    ): LengthAwarePaginator;

    /**
     * Mengambil summary outstanding AP Bill.
     */
    public function getSummary(array $filters = []): object;
}
