<?php

declare(strict_types=1);

namespace App\Repositories\RolePermission\Contracts;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Support\Collection;

interface RolePermissionRepositoryInterface
{
    public function getPermissions(Role $role): Collection;

    public function assign(Role $role, Permission $permission): void;

    public function sync(Role $role, array $permissionIds): void;

    public function remove(Role $role, Permission $permission): void;
}
