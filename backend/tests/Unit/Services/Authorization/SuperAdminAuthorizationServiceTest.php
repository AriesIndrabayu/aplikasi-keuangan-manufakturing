<?php

namespace Tests\Unit\Services\Authorization;

use App\Models\Menu;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Authorization\SuperAdminAuthorizationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SuperAdminAuthorizationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_is_detected_from_role(): void
    {
        $role = Role::query()->create([
            'code' => 'SUPER_ADMIN',
            'name' => 'Super Admin',
        ]);

        $user = User::factory()->create([
            'is_developer' => false,
        ]);

        $user->roles()->attach($role);

        $service = app(
            SuperAdminAuthorizationService::class
        );

        $this->assertTrue(
            $service->isSuperAdmin($user)
        );
    }

    public function test_regular_user_is_not_super_admin(): void
    {
        $role = Role::query()->create([
            'code' => 'OPERATOR',
            'name' => 'Operator',
        ]);

        $user = User::factory()->create([
            'is_developer' => false,
        ]);

        $user->roles()->attach($role);

        $service = app(
            SuperAdminAuthorizationService::class
        );

        $this->assertFalse(
            $service->isSuperAdmin($user)
        );
    }

    public function test_developer_is_not_super_admin_even_if_role_is_attached(): void
    {
        $role = Role::query()->create([
            'code' => 'SUPER_ADMIN',
            'name' => 'Super Admin',
        ]);

        $user = User::factory()->create([
            'is_developer' => true,
        ]);

        $user->roles()->attach($role);

        $service = app(
            SuperAdminAuthorizationService::class
        );

        $this->assertFalse(
            $service->isSuperAdmin($user)
        );
    }

    public function test_super_admin_has_any_permission(): void
    {
        $role = Role::query()->create([
            'code' => 'SUPER_ADMIN',
            'name' => 'Super Admin',
        ]);

        $user = User::factory()->create([
            'is_developer' => false,
        ]);

        $user->roles()->attach($role);

        $service = app(
            SuperAdminAuthorizationService::class
        );

        $this->assertTrue(
            $service->canPermission(
                $user,
                'any.permission'
            )
        );
    }

    public function test_super_admin_has_any_menu(): void
    {
        $role = Role::query()->create([
            'code' => 'SUPER_ADMIN',
            'name' => 'Super Admin',
        ]);

        $user = User::factory()->create([
            'is_developer' => false,
        ]);

        $user->roles()->attach($role);

        $service = app(
            SuperAdminAuthorizationService::class
        );

        $this->assertTrue(
            $service->canMenu(
                $user,
                'any.menu'
            )
        );
    }

    public function test_super_admin_can_access_permission_without_permission_role_pivot(): void
    {
        $role = Role::query()->create([
            'code' => 'SUPER_ADMIN',
            'name' => 'Super Admin',
        ]);

        $user = User::factory()->create([
            'is_developer' => false,
        ]);

        $user->roles()->attach($role);

        $permission = Permission::query()->create([
            'code' => 'production.test.auto-access',
            'name' => 'Production Test Auto Access',
        ]);

        $this->assertTrue(
            DB::table('permission_role')
                ->where('role_id', $role->id)
                ->where('permission_id', $permission->id)
                ->exists()
        );

        $service = app(
            SuperAdminAuthorizationService::class
        );

        $this->assertTrue(
            $service->canPermission(
                $user,
                $permission->code
            )
        );
    }

    public function test_super_admin_can_access_menu_without_role_menus_pivot(): void
    {
        $role = Role::query()->create([
            'code' => 'SUPER_ADMIN',
            'name' => 'Super Admin',
        ]);

        $user = User::factory()->create([
            'is_developer' => false,
        ]);

        $user->roles()->attach($role);

        $menu = Menu::query()->create([
            'code' => 'production.test.auto-menu',
            'name' => 'Production Test Auto Menu',
            'route_name' => null,
            'icon' => null,
            'sort_order' => 999,
            'is_active' => true,
        ]);

        $this->assertTrue(
            DB::table('role_menus')
                ->where('role_id', $role->id)
                ->where('menu_id', $menu->id)
                ->exists()
        );

        $service = app(
            SuperAdminAuthorizationService::class
        );

        $this->assertTrue(
            $service->canMenu(
                $user,
                $menu->code
            )
        );
    }
}
