<?php

declare(strict_types=1);

namespace App\Services\AccountPayable;

use App\Repositories\AccountPayable\Contracts\ApOutstandingRepositoryInterface;
use App\Services\AccountPayable\Contracts\ApOutstandingServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ApOutstandingService implements ApOutstandingServiceInterface
{
    public function __construct(
        protected ApOutstandingRepositoryInterface $repository
    ) {}

    /**
     * Mengambil daftar AP Bill beserta informasi outstanding.
     */
    public function paginate(
        int $perPage,
        array $filters = []
    ): LengthAwarePaginator {
        return $this->repository->paginate(
            $perPage,
            $filters
        );
    }

    /**
     * Mengambil summary outstanding AP Bill berdasarkan filter.
     */
    public function getSummary(array $filters = []): object
    {
        return $this->repository->getSummary($filters);
    }
}
