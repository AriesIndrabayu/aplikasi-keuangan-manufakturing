<?php

declare(strict_types=1);

namespace App\Services\Master\Contracts;

use App\Models\TaxCode;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface TaxCodeServiceInterface
{
    public function paginate(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator;

    public function findById(int $id): ?TaxCode;

    public function create(array $data): TaxCode;

    public function update(TaxCode $taxCode, array $data): TaxCode;

    public function delete(TaxCode $taxCode): bool;

    public function paginateTrashed(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator;

    public function findTrashedById(int $id): ?TaxCode;

    public function restore(TaxCode $taxCode): bool;

    public function forceDelete(TaxCode $taxCode): bool;
}
