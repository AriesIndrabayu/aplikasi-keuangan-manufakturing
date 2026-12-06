<?php

namespace App\Services\AccountReceivable\Contracts;

use App\Models\AccountReceivable\ArReceipt;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ArReceiptServiceInterface
{
    public function paginate(int $perPage, array $filters = []): LengthAwarePaginator;

    public function findById(int $id): ?ArReceipt;

    public function create(array $data): ArReceipt;

    public function update(ArReceipt $receipt, array $data): ArReceipt;

    public function delete(ArReceipt $receipt): void;

    public function post(int $receiptId, int $userId): ArReceipt;
}
