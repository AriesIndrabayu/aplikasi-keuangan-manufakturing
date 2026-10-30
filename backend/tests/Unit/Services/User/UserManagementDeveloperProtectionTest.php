<?php

namespace Tests\Unit\Services\User;

use App\Exceptions\Api\BusinessException;
use App\Models\Role;
use App\Models\User;
use App\Services\User\UserManagementService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementDeveloperProtectionTest extends TestCase
{
    use RefreshDatabase;

    private User $developer;

    private User $regularUser;

    private Role $role;

    protected function setUp(): void
    {
        parent::setUp();

        $this->developer = User::factory()->create([
            'nip' => 'DEV001',
            'name' => 'Developer',
            'email' => 'developer@test.local',
            'is_developer' => true,
        ]);

        $this->regularUser = User::factory()->create([
            'is_developer' => false,
        ]);

        $this->role = Role::query()->create([
            'code' => 'OPERATOR',
            'name' => 'Operator',
        ]);
    }

    public function test_developer_is_not_returned_by_find_by_id(): void
    {
        $service = app(UserManagementService::class);

        $this->assertNull(
            $service->findById($this->developer->id)
        );
    }

    public function test_developer_is_not_returned_by_find_by_nip(): void
    {
        $service = app(UserManagementService::class);

        $this->assertNull(
            $service->findByNip($this->developer->nip)
        );
    }

    public function test_developer_is_not_returned_by_find_by_email(): void
    {
        $service = app(UserManagementService::class);

        $this->assertNull(
            $service->findByEmail($this->developer->email)
        );
    }

    public function test_developer_is_not_returned_from_pagination(): void
    {
        User::factory()->create([
            'is_developer' => false,
        ]);

        $service = app(UserManagementService::class);

        $result = $service->paginateUsers();

        $this->assertInstanceOf(
            LengthAwarePaginator::class,
            $result
        );

        $users = $result->items();

        $this->assertFalse(
            collect($users)->contains(
                fn (User $user) => $user->id === $this->developer->id
            )
        );
    }

    public function test_developer_cannot_be_updated(): void
    {
        $this->expectException(BusinessException::class);

        $service = app(UserManagementService::class);

        $service->update(
            $this->developer,
            [
                'name' => 'Modified Developer',
            ]
        );
    }

    public function test_developer_cannot_be_deleted(): void
    {
        $this->expectException(BusinessException::class);
        $service = app(UserManagementService::class);
        $service->delete($this->developer);
    }

    public function test_developer_cannot_be_assigned_role(): void
    {
        $this->expectException(BusinessException::class);
        $service = app(UserManagementService::class);
        $service->assignRole(
            $this->developer,
            $this->role->id
        );
    }

    public function test_developer_cannot_have_role_removed(): void
    {
        $this->expectException(BusinessException::class);
        $this->developer->roles()->attach($this->role);

        $service = app(UserManagementService::class);

        $service->removeRole(
            $this->developer,
            $this->role->id
        );
    }

    public function test_developer_cannot_have_roles_synced(): void
    {
        $this->expectException(BusinessException::class);

        $service = app(UserManagementService::class);

        $service->syncRoles(
            $this->developer,
            [$this->role->id]
        );
    }

    public function test_regular_user_cannot_be_promoted_to_developer(): void
    {
        $service = app(UserManagementService::class);

        $service->update($this->regularUser, [
            'is_developer' => true,
            'name' => 'Attempted Developer',
        ]);

        $this->regularUser->refresh();

        $this->assertFalse(
            (bool) $this->regularUser->is_developer
        );
    }
}
