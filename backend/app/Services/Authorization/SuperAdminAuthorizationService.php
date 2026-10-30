<?php

namespace App\Services\Authorization;

use App\Models\User;

class SuperAdminAuthorizationService
{
    /**
     * Determine whether the user is Super Admin.
     *
     * Developer account is intentionally excluded from RBAC.
     */
    public function isSuperAdmin(User $user): bool
    {
        if ($user->is_developer) {
            return false;
        }

        return $user->roles()
            ->where('code', 'SUPER_ADMIN')
            ->exists();
    }

    /**
     * Super Admin has access to every permission.
     */
    public function canPermission(
        User $user,
        string $permissionCode
    ): bool {
        return $this->isSuperAdmin($user);
    }

    /**
     * Super Admin has access to every menu.
     */
    public function canMenu(
        User $user,
        string $menuCode
    ): bool {
        return $this->isSuperAdmin($user);
    }
}
