<?php

namespace App\Observers;

use App\Models\Menu;
use App\Models\Role;

class MenuObserver
{
    public function created(Menu $menu): void
    {
        $role = Role::query()
            ->where('code', 'SUPER_ADMIN')
            ->first();

        if ($role) {
            $role->menus()->syncWithoutDetaching([
                $menu->id,
            ]);
        }
    }
}
