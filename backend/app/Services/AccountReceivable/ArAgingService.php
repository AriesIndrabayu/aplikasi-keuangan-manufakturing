<?php

namespace App\Services\AccountReceivable;

use App\Repositories\AccountReceivable\Contracts\ArAgingRepositoryInterface;
use App\Services\AccountReceivable\Contracts\ArAgingServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ArAgingService implements ArAgingServiceInterface
{
    public function __construct(
        protected ArAgingRepositoryInterface $repository
    ) {}

    /**
     * Mengambil daftar invoice Aging.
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
