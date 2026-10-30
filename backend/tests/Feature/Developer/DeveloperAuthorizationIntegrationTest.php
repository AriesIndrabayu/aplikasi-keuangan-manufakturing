<?php

namespace Tests\Feature\Developer;

use App\Models\Menu;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Authorization\SuperAdminAuthorizationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeveloperAuthorizationIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_developer_does_not_require_rbac_role(): void
    {
        $developer = User::factory()->create([
            'is_developer' => true,
        ]);

        $this->assertTrue($developer->is_developer);

        $this->assertCount(
            0,
            $developer->roles
        );
    }

    public function test_super_admin_has_permission_without_permission_role_pivot(): void
    {
        $role = Role::query()->create([
            'code' => 'SUPER_ADMIN',
            'name' => 'Super Admin',
        ]);

        $permission = Permission::query()->create([
            'code' => 'production.secret_test',
            'name' => 'Production Secret Test',
        ]);

        $user = User::factory()->create([
            'is_developer' => false,
        ]);

        $user->roles()->attach($role);

        $this->assertDatabaseMissing('permission_role', [
            'role_id' => $role->id,
            'permission_id' => $permission->id,
        ]);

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

    public function test_super_admin_has_menu_without_role_menus_pivot(): void
    {
        $role = Role::query()->create([
            'code' => 'SUPER_ADMIN',
            'name' => 'Super Admin',
        ]);

        $menu = Menu::query()->create([
            'code' => 'production.secret-test',
            'name' => 'Production Secret Test',
            'route_name' => 'production.secret-test',
            'is_active' => true,
        ]);

        $user = User::factory()->create([
            'is_developer' => false,
        ]);

        $user->roles()->attach($role);

        $this->assertDatabaseMissing('role_menus', [
            'role_id' => $role->id,
            'menu_id' => $menu->id,
        ]);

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

    public function test_developer_and_super_admin_are_mutually_exclusive(): void
    {
        $developerRole = Role::query()->create([
            'code' => 'SUPER_ADMIN',
            'name' => 'Super Admin',
        ]);

        $developer = User::factory()->create([
            'nip' => 'DEV001',
            'email' => 'developer@test.local',
            'is_developer' => true,
        ]);

        $developer->roles()->attach($developerRole);

        $service = app(
            SuperAdminAuthorizationService::class
        );

        $this->assertFalse(
            $service->isSuperAdmin($developer)
        );

        $this->assertTrue(
            $developer->is_developer
        );
    }
}
