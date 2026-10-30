<?php

namespace Tests\Feature\Api\Auth;

use App\Models\LicenseKey;
use App\Models\Menu;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\License\LicenseIntegrityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class SuperAdminBootstrapTest extends TestCase
{
    use RefreshDatabase;

    public function test_developer_can_create_super_admin_with_full_access(): void
    {
        $developer = User::factory()->create([
            'is_developer' => true,
        ]);

        $token = JWTAuth::fromUser($developer);

        $license = LicenseKey::create([
            'key' => 'TEST-SUPER-ADMIN-LICENSE',
            'expired_date' => now()->addYear()->format('Y-m-d'),
            'type_signature' => 'TEST',
            'company_name' => 'Test Company',
            'is_active' => true,
            'is_trial' => false,
            'bind_domain' => null,
            'bind_ip' => null,
            'ecrt' => '',
        ]);

        app(LicenseIntegrityService::class)->refresh($license);

        Permission::query()->create([
            'code' => 'production.view',
            'name' => 'Production View',
        ]);

        Menu::query()->create([
            'code' => 'production',
            'name' => 'Production',
            'is_active' => true,
        ]);

        $response = $this
            ->withHeaders([
                'Authorization' => 'Bearer '.$token,
                'X-License-Key' => $license->key,
            ])
            ->postJson('/api/v1/devel/users/super-admin', [
                'name' => 'Bayu',
                'email' => 'indra13498@gmail.com',
                'nip' => '123456789',
            ]);

        $response->assertStatus(201);

        // ...
    }

    public function test_new_permission_and_menu_are_automatically_assigned_to_super_admin(): void
    {
        $role = Role::query()->create([
            'code' => 'SUPER_ADMIN',
            'name' => 'Super Admin',
        ]);

        $permission = Permission::query()->create([
            'code' => 'production.create',
            'name' => 'Production Create',
        ]);

        $menu = Menu::query()->create([
            'code' => 'production-create',
            'name' => 'Production Create',
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('permission_role', [
            'role_id' => $role->id,
            'permission_id' => $permission->id,
        ]);

        $this->assertDatabaseHas('role_menus', [
            'role_id' => $role->id,
            'menu_id' => $menu->id,
        ]);
    }
}
