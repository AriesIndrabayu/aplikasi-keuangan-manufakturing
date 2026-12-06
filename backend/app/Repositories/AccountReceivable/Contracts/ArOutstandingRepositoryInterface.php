<?php

declare(strict_types=1);

namespace App\Repositories\AccountReceivable\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ArOutstandingRepositoryInterface
{
    public function paginate(
        int $perPage,
        array $filters = []
    ): LengthAwarePaginator;

    public function findInvoiceOutstanding(int $invoiceId): ?object;

    public function getSummary(?int $customerId = null): object;
}
