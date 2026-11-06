<?php

declare(strict_types=1);

namespace App\Services\Master\Contracts;

use App\Models\FiscalYear;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface FiscalYearServiceInterface
{
    public function paginate(int $perPage = 15, ?string $search = null): LengthAwarePaginator;
    public function findById(int $id): ?FiscalYear;
    public function create(array $data): FiscalYear;
    public function update(FiscalYear $item, array $data): FiscalYear;
    public function delete(FiscalYear $item): bool;
    public function paginateTrashed(int $perPage = 15, ?string $search = null): LengthAwarePaginator;
    public function findTrashedById(int $id): ?FiscalYear;
    public function restore(FiscalYear $item): bool;
    public function forceDelete(FiscalYear $item): bool;
}
