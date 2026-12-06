<?php

declare(strict_types=1);

namespace App\Services\AccountReceivable\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ArOutstandingServiceInterface
{
    public function paginate(
        int $perPage = 15,
        array $filters = []
    ): LengthAwarePaginator;

    public function findInvoiceOutstanding(int $invoiceId): ?object;

    public function getSummary(
        ?int $customerId = null
    ): object;

    public function getCustomerOutstanding(
        int $customerId,
        int $perPage = 15
    ): LengthAwarePaginator;
}
