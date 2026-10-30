<?php

namespace Tests\Feature\Models;

use App\Models\Menu;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacRelationshipTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_roles_relationship_works(): void
    {
        $user = User::factory()->create();

        $role = Role::create([
            'code' => 'ADMIN',
            'name' => 'Administrator',
        ]);

        $user->roles()->attach($role);

        $this->assertTrue(
            $user->roles->contains($role)
        );

        $this->assertTrue(
            $role->users->contains($user)
        );
    }

    public function test_role_permissions_relationship_works(): void
    {
        $role = Role::create([
            'code' => 'PROD_ADMIN',
            'name' => 'Production Administrator',
        ]);

        $permission = Permission::create([
            'code' => 'production.view',
            'name' => 'View Production',
        ]);

        $role->permissions()->attach($permission);

        $this->assertTrue(
            $role->permissions->contains($permission)
        );

        $this->assertTrue(
            $permission->roles->contains($role)
        );
    }

    public function test_role_menus_relationship_works(): void
    {
        $role = Role::create([
            'code' => 'SUPERVISOR',
            'name' => 'Supervisor',
        ]);

        $menu = Menu::create([
            'code' => 'production',
            'name' => 'Production',
            'route_name' => 'production.index',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $role->menus()->attach($menu);

        $this->assertTrue(
            $role->menus->contains($menu)
        );

        $this->assertTrue(
            $menu->roles->contains($role)
        );
    }

    public function test_menu_parent_children_relationship_works(): void
    {
        $parent = Menu::create([
            'code' => 'master-data',
            'name' => 'Master Data',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $child = Menu::create([
            'parent_id' => $parent->id,
            'code' => 'products',
            'name' => 'Products',
            'route_name' => 'products.index',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->assertTrue(
            $child->parent->is($parent)
        );

        $this->assertTrue(
            $parent->children->contains($child)
        );
    }
}
