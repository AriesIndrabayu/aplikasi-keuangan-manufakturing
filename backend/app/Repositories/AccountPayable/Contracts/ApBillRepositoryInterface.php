<?php

declare(strict_types=1);

namespace App\Repositories\AccountPayable\Contracts;

use App\Models\AccountPayable\ApBill;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ApBillRepositoryInterface
{
    public function paginate(array $filters = []): LengthAwarePaginator;

    public function findById(int $id): ?ApBill;

    public function findForUpdate(int $id): ?ApBill;

    public function create(array $data, array $details): ApBill;

    public function update(
        ApBill $bill,
        array $data,
        array $details
    ): ApBill;

    public function delete(ApBill $bill): bool;
}
