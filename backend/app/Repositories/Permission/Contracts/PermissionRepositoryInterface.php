<?php

declare(strict_types=1);

namespace App\Repositories\Permission\Contracts;

use App\Models\Permission;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface PermissionRepositoryInterface
{
    public function paginate(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator;

    public function findById(int $id): ?Permission;

    public function create(array $data): Permission;

    public function update(
        Permission $permission,
        array $data
    ): Permission;

    public function delete(Permission $permission): bool;

    public function paginateTrashed(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator;

    public function findTrashedById(int $id): ?Permission;

    public function restore(Permission $permission): bool;

    public function forceDelete(Permission $permission): bool;
}
