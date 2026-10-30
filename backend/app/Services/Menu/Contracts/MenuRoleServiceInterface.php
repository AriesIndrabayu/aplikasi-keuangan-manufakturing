<?php

declare(strict_types=1);

namespace App\Services\Menu\Contracts;

use App\Models\Menu;
use App\Models\Role;
use Illuminate\Database\Eloquent\Collection;

interface MenuRoleServiceInterface
{
    public function getRoles(Menu $menu): Collection;

    public function assign(Menu $menu, Role $role): void;

    /**
     * @param  array<int>  $roleIds
     */
    public function sync(Menu $menu, array $roleIds): void;

    public function remove(Menu $menu, Role $role): void;
}
