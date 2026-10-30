<?php

declare(strict_types=1);

namespace App\Services\RolePermission\Contracts;

use App\Models\Role;
use Illuminate\Support\Collection;

interface RolePermissionServiceInterface
{
    public function getPermissions(Role $role): Collection;

    public function assign(Role $role, int $permissionId): Collection;

    public function sync(Role $role, array $permissionIds): Collection;

    public function remove(Role $role, int $permissionId): Collection;
}
