<?php

declare(strict_types=1);

namespace App\Services\Budget\Contracts;

use App\Models\Budget;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface BudgetServiceInterface
{
    public function paginate(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator;

    public function findById(int $id): ?Budget;

    public function create(array $data): Budget;

    public function update(Budget $item, array $data): Budget;

    public function delete(Budget $item): bool;

    public function paginateTrashed(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator;

    public function findByIdWithTrashed(int $id): ?Budget;

    public function restore(Budget $item): bool;

    public function forceDelete(Budget $item): bool;
}
