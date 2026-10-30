<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Menu;
use App\Models\Role;
use Illuminate\Database\Eloquent\Collection;

class MenuRoleRepository
{
    /**
     * Get roles assigned to a menu.
     */
    public function getRoles(Menu $menu): Collection
    {
        return $menu->roles()
            ->where('roles.code', '!=', 'SUPER_ADMIN')
            ->orderBy('code')
            ->get();
    }

    /**
     * Assign one role to a menu.
     */
    public function assign(Menu $menu, Role $role): void
    {
        $menu->roles()->syncWithoutDetaching([$role->id]);
    }

    /**
     * Synchronize all roles assigned to a menu.
     *
     * @param  array<int>  $roleIds
     */
    public function sync(Menu $menu, array $roleIds): void
    {
        $menu->roles()->sync($roleIds);
    }

    /**
     * Remove one role from a menu.
     */
    public function remove(Menu $menu, Role $role): void
    {
        $menu->roles()->detach($role->id);
    }
}
