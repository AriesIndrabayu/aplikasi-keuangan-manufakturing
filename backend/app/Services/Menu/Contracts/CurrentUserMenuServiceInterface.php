<?php

namespace App\Services\Menu\Contracts;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface CurrentUserMenuServiceInterface
{
    /**
     * Get menus accessible by the current user.
     *
     * Developer and Super Admin receive all active menus.
     * Normal users receive menus assigned through their roles,
     * including required ancestors for tree navigation.
     */
    public function getMenus(User $user): Collection;
}
