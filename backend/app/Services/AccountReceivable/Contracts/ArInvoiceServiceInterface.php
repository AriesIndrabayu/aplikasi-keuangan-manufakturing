<?php

declare(strict_types=1);

namespace App\Services\AccountReceivable\Contracts;

use App\Models\AccountReceivable\ArInvoice;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ArInvoiceServiceInterface
{
    public function paginate(array $filters): LengthAwarePaginator;

    public function findById(int $id): ArInvoice;

    public function create(array $data, int $userId): ArInvoice;

    public function update(int $id, array $data): ArInvoice;

    public function delete(int $id): bool;

    public function post(int $id, int $userId): ArInvoice;
}
