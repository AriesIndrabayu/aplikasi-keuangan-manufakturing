<?php

declare(strict_types=1);

namespace App\Services\AccountReceivable;

use App\Repositories\AccountReceivable\Contracts\ArOutstandingRepositoryInterface;
use App\Services\AccountReceivable\Contracts\ArOutstandingServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ArOutstandingService implements ArOutstandingServiceInterface
{
    public function __construct(
        private readonly ArOutstandingRepositoryInterface $repository,
    ) {}

    public function paginate(
        int $perPage = 15,
        array $filters = []
    ): LengthAwarePaginator {
        $perPage = max(1, min($perPage, 100));

        return $this->repository->paginate(
            $perPage,
            $filters
        );
    }

    public function findInvoiceOutstanding(int $invoiceId): ?object
    {
        return $this->repository->findInvoiceOutstanding($invoiceId);
    }

    public function getSummary(?int $customerId = null): object
    {
        return $this->repository->getSummary($customerId);
    }

    public function getCustomerOutstanding(
        int $customerId,
        int $perPage = 15
    ): LengthAwarePaginator {
        $perPage = max(1, min($perPage, 100));

        return $this->repository->paginate(
            $perPage,
            ['customer_id' => $customerId]
        );
    }
}
