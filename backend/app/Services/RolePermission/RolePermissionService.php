<?php

declare(strict_types=1);

namespace App\Services\RolePermission;

use App\Exceptions\Api\BusinessException;
use App\Models\Permission;
use App\Models\Role;
use App\Repositories\RolePermission\Contracts\RolePermissionRepositoryInterface;
use App\Services\RolePermission\Contracts\RolePermissionServiceInterface;
use Illuminate\Support\Collection;

final class RolePermissionService implements RolePermissionServiceInterface
{
    public function __construct(
        private readonly RolePermissionRepositoryInterface $repository,
    ) {}

    public function getPermissions(Role $role): Collection
    {
        return $this->repository->getPermissions($role);
    }

    public function assign(Role $role, int $permissionId): Collection
    {
        $this->ensureRoleCanBeManaged($role);

        $permission = Permission::query()->find($permissionId);

        if ($permission === null) {
            throw new BusinessException(
                'PERMISSION_NOT_FOUND',
                404
            );
        }

        $this->repository->assign($role, $permission);

        return $this->repository->getPermissions($role);
    }

    public function sync(Role $role, array $permissionIds): Collection
    {
        $this->ensureRoleCanBeManaged($role);

        $permissionIds = array_values(
            array_unique(
                array_map('intval', $permissionIds)
            )
        );

        if ($permissionIds !== []) {
            $existingIds = Permission::query()
                ->whereIn('id', $permissionIds)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $missingIds = array_values(
                array_diff($permissionIds, $existingIds)
            );

            if ($missingIds !== []) {
                throw new BusinessException(
                    'PERMISSION_NOT_FOUND',
                    404
                );
            }
        }

        $this->repository->sync($role, $permissionIds);

        return $this->repository->getPermissions($role);
    }

    public function remove(Role $role, int $permissionId): Collection
    {
        $this->ensureRoleCanBeManaged($role);

        $permission = Permission::query()->find($permissionId);

        if ($permission === null) {
            throw new BusinessException(
                'PERMISSION_NOT_FOUND',
                404
            );
        }

        $this->repository->remove($role, $permission);

        return $this->repository->getPermissions($role);
    }

    private function ensureRoleCanBeManaged(Role $role): void
    {
        if ($role->code === 'SUPER_ADMIN') {
            throw new BusinessException(
                'SUPER_ADMIN_ROLE_PROTECTED',
                403
            );
        }
    }
}
