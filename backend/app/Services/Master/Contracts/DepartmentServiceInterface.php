<?php

declare(strict_types=1);

namespace App\Services\Master\Contracts;

use App\Models\Department;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface DepartmentServiceInterface
{
    public function paginate(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator;

    public function findById(int $id): ?Department;

    public function create(array $data): Department;

    public function update(
        Department $department,
        array $data
    ): Department;

    public function delete(Department $department): bool;

    public function paginateTrashed(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator;

    public function findTrashedById(int $id): ?Department;

    public function restore(Department $department): bool;

    public function forceDelete(Department $department): bool;
}
