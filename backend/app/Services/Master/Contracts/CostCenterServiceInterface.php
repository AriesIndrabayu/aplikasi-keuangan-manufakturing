<?php

declare(strict_types=1);

namespace App\Services\Master\Contracts;

use App\Models\CostCenter;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface CostCenterServiceInterface
{
    public function paginate(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator;

    public function findById(int $id): ?CostCenter;

    public function create(array $data): CostCenter;

    public function update(
        CostCenter $costCenter,
        array $data
    ): CostCenter;

    public function delete(CostCenter $costCenter): bool;

    public function paginateTrashed(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator;

    public function findTrashedById(int $id): ?CostCenter;

    public function restore(CostCenter $costCenter): bool;

    public function forceDelete(CostCenter $costCenter): bool;
}
