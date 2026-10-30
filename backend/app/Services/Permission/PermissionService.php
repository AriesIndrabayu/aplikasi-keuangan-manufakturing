<?php

declare(strict_types=1);

namespace App\Services\Permission;

use App\Exceptions\Api\BusinessException;
use App\Models\Permission;
use App\Repositories\Permission\Contracts\PermissionRepositoryInterface;
use App\Services\Permission\Contracts\PermissionServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PermissionService implements PermissionServiceInterface
{
    public function __construct(
        private readonly PermissionRepositoryInterface $permissionRepository
    ) {}

    public function paginate(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        return $this->permissionRepository->paginate(
            $perPage,
            $search
        );
    }

    public function findById(int $id): Permission
    {
        $permission = $this->permissionRepository->findById($id);

        if ($permission === null) {
            throw new BusinessException(
                'PERMISSION_NOT_FOUND',
                404
            );
        }

        return $permission;
    }

    public function create(array $data): Permission
    {
        return $this->permissionRepository->create($data);
    }

    public function update(
        Permission $permission,
        array $data
    ): Permission {
        return $this->permissionRepository->update(
            $permission,
            $data
        );
    }

    public function delete(Permission $permission): bool
    {
        return $this->permissionRepository->delete($permission);
    }

    public function paginateTrashed(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        return $this->permissionRepository->paginateTrashed(
            $perPage,
            $search
        );
    }

    public function findTrashedById(int $id): Permission
    {
        $permission = $this->permissionRepository->findTrashedById($id);

        if ($permission === null) {
            throw new BusinessException(
                'PERMISSION_NOT_FOUND',
                404
            );
        }

        return $permission;
    }

    public function restore(Permission $permission): bool
    {
        return $this->permissionRepository->restore($permission);
    }

    public function forceDelete(Permission $permission): bool
    {
        return $this->permissionRepository->forceDelete($permission);
    }
}
