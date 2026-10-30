<?php

namespace App\Observers;

use App\Models\Permission;
use App\Models\Role;

class PermissionObserver
{
    public function created(Permission $permission): void
    {
        $role = Role::query()
            ->where('code', 'SUPER_ADMIN')
            ->first();

        if ($role) {
            $role->permissions()->syncWithoutDetaching([
                $permission->id,
            ]);
        }
    }
}
