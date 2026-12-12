<?php

namespace App\Services\AccountPayable;

use App\Repositories\AccountPayable\Contracts\ApAgingRepositoryInterface;
use App\Services\AccountPayable\Contracts\ApAgingServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ApAgingService implements ApAgingServiceInterface
{
    public function __construct(
        protected ApAgingRepositoryInterface $repository
    ) {}

    /**
     * Mengambil daftar bill Aging.
     */
    public function paginate(
        string $asOfDate,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        return $this->repository->paginate(
            $asOfDate,
            $filters,
            $perPage
        );
    }

    /**
     * Mengambil summary Aging.
     */
    public function getSummary(
        string $asOfDate,
        array $filters = []
    ): array {
        return $this->repository->getSummary(
            $asOfDate,
            $filters
        );
    }
}
