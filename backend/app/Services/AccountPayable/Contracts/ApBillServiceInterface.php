<?php

declare(strict_types=1);

namespace App\Services\AccountPayable\Contracts;

use App\Models\AccountPayable\ApBill;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ApBillServiceInterface
{
    public function paginate(array $filters = []): LengthAwarePaginator;

    public function create(array $data, int $userId): ApBill;

    public function findById(int $id): ApBill;

    public function update(int $id, array $data): ApBill;

    public function delete(int $id): void;

    public function post(int $id, int $userId): ApBill;
}
