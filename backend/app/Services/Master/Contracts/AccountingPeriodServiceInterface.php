<?php

declare(strict_types=1);

namespace App\Services\Master\Contracts;

use App\Models\AccountingPeriod;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface AccountingPeriodServiceInterface
{
    public function paginate(int $perPage = 15, ?string $search = null): LengthAwarePaginator;
    public function findById(int $id): ?AccountingPeriod;
    public function create(array $data): AccountingPeriod;
    public function update(AccountingPeriod $item, array $data): AccountingPeriod;
    public function delete(AccountingPeriod $item): bool;
    public function paginateTrashed(int $perPage = 15, ?string $search = null): LengthAwarePaginator;
    public function findTrashedById(int $id): ?AccountingPeriod;
    public function restore(AccountingPeriod $item): bool;
    public function forceDelete(AccountingPeriod $item): bool;
}
