<?php

namespace App\Services\AccountPayable;

use App\Repositories\AccountPayable\Contracts\ApMonitoringRepositoryInterface;
use App\Services\AccountPayable\Contracts\ApMonitoringServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ApMonitoringService implements ApMonitoringServiceInterface
{
    public function __construct(
        protected ApMonitoringRepositoryInterface $repository
    ) {}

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
