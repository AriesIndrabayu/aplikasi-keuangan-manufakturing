<?php

declare(strict_types=1);

namespace App\Repositories\Permission;

use App\Models\Permission;
use App\Repositories\Permission\Contracts\PermissionRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PermissionRepository implements PermissionRepositoryInterface
{
    public function paginate(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        return Permission::query()
            ->when(
                $search !== null && $search !== '',
                function ($query) use ($search): void {
                    $query->where(function ($query) use ($search): void {
                        $query
                            ->where('code', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%");
                    });
                }
            )
            ->orderBy('code')
            ->orderBy('id')
            ->paginate($perPage);
    }

    public function findById(int $id): ?Permission
    {
        return Permission::query()->find($id);
    }

    public function create(array $data): Permission
    {
        return Permission::query()->create($data);
    }

    public function update(
        Permission $permission,
        array $data
    ): Permission {
        $permission->update($data);

        return $permission->refresh();
    }

    public function delete(Permission $permission): bool
    {
        return $permission->delete();
    }

    public function paginateTrashed(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        return Permission::onlyTrashed()
            ->when(
                $search !== null && $search !== '',
                function ($query) use ($search): void {
                    $query->where(function ($query) use ($search): void {
                        $query
                            ->where('code', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%");
                    });
                }
            )
            ->orderBy('deleted_at', 'desc')
            ->orderBy('id')
            ->paginate($perPage);
    }

    public function findTrashedById(int $id): ?Permission
    {
        return Permission::onlyTrashed()->find($id);
    }

    public function restore(Permission $permission): bool
    {
        return $permission->restore();
    }

    public function forceDelete(Permission $permission): bool
    {
        return $permission->forceDelete();
    }
}
