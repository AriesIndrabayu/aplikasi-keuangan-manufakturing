<?php

namespace App\Services\AccountReceivable;

use App\Repositories\AccountReceivable\Contracts\ArMonitoringRepositoryInterface;
use App\Services\AccountReceivable\Contracts\ArMonitoringServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ArMonitoringService implements ArMonitoringServiceInterface
{
    public function __construct(
        protected ArMonitoringRepositoryInterface $repository
    ) {}

    /**
     * Mengambil daftar monitoring piutang.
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
     * Mengambil summary monitoring piutang.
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
