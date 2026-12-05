<?php

declare(strict_types=1);

namespace App\Repositories\AccountReceivable\Contracts;

use App\Models\AccountReceivable\ArInvoice;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ArInvoiceRepositoryInterface
{
    public function paginate(array $filters): LengthAwarePaginator;

    public function findById(int $id): ?ArInvoice;

    public function findForUpdate(int $id): ?ArInvoice;

    public function create(array $data, array $details): ArInvoice;

    public function update(
        ArInvoice $invoice,
        array $data,
        array $details
    ): ArInvoice;

    public function delete(ArInvoice $invoice): bool;
}
