<?php

declare(strict_types=1);

namespace App\Repositories\RolePermission;

use App\Models\Permission;
use App\Models\Role;
use App\Repositories\RolePermission\Contracts\RolePermissionRepositoryInterface;
use Illuminate\Support\Collection;

final class RolePermissionRepository implements RolePermissionRepositoryInterface
{
    public function getPermissions(Role $role): Collection
    {
        return $role->permissions()
            ->orderBy('code')
            ->get();
    }

    public function assign(Role $role, Permission $permission): void
    {
        $role->permissions()->syncWithoutDetaching([
            $permission->id,
        ]);
    }

    public function sync(Role $role, array $permissionIds): void
    {
        $role->permissions()->sync($permissionIds);
    }

    public function remove(Role $role, Permission $permission): void
    {
        $role->permissions()->detach($permission->id);
    }
}
