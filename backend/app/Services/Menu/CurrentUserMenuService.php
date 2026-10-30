<?php

declare(strict_types=1);

namespace App\Services\Menu;

use App\Models\Menu;
use App\Models\User;
use App\Services\Menu\Contracts\CurrentUserMenuServiceInterface;
use Illuminate\Database\Eloquent\Collection;

class CurrentUserMenuService implements CurrentUserMenuServiceInterface
{
    public function getMenus(User $user): Collection
    {
        /*
         * Load all active menus once.
         *
         * This also gives us the complete menu hierarchy
         * required to resolve ancestors.
         */
        $allMenus = Menu::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        /*
         * Developer and Super Admin have full menu access.
         */
        if (
            $user->is_developer
            || $user->roles()->where('code', 'SUPER_ADMIN')->exists()
        ) {
            return $this->buildTree($allMenus);
        }

        /*
         * Get menu IDs assigned through the user's roles.
         */
        $assignedMenuIds = $user->roles()
            ->with('menus:id,parent_id')
            ->get()
            ->flatMap(fn ($role) => $role->menus->pluck('id'))
            ->unique()
            ->values();

        /*
         * User has no assigned menus.
         */
        if ($assignedMenuIds->isEmpty()) {
            return new Collection;
        }

        /*
         * Build lookup by ID for efficient ancestor resolution.
         */
        $menuById = $allMenus->keyBy('id');

        $accessibleIds = collect();

        foreach ($assignedMenuIds as $menuId) {
            /*
             * Ignore menu assignments that no longer exist
             * or are inactive.
             */
            if (! $menuById->has($menuId)) {
                continue;
            }

            $current = $menuById->get($menuId);

            /*
             * Include the assigned menu and all active ancestors.
             */
            while ($current !== null) {
                $accessibleIds->push($current->id);

                if ($current->parent_id === null) {
                    break;
                }

                $current = $menuById->get($current->parent_id);

                if ($current === null) {
                    break;
                }
            }
        }

        // return $allMenus
        //     ->filter(fn (Menu $menu) => $accessibleIds->contains($menu->id))
        //     ->values();
        $accessibleMenus = $allMenus
            ->filter(
                fn (Menu $menu) => $accessibleIds->contains($menu->id)
            )
            ->values();

        return $this->buildTree($accessibleMenus);
    }

    private function buildTree(Collection $menus): Collection
    {
        $menusById = $menus->keyBy('id');

        foreach ($menus as $menu) {
            $menu->setRelation(
                'children',
                new Collection
            );
        }

        $roots = new Collection;

        foreach ($menus as $menu) {
            if ($menu->parent_id === null) {
                $roots->push($menu);

                continue;
            }

            $parent = $menusById->get($menu->parent_id);

            if ($parent === null) {
                continue;
            }

            $children = $parent->getRelation('children');

            $children->push($menu);
        }

        return $roots
            ->sortBy([
                ['sort_order', 'asc'],
                ['id', 'asc'],
            ])
            ->values();
    }
}
