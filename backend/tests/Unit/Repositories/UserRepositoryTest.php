<?php

namespace Tests\Unit\Repositories;

use App\Models\Role;
use App\Models\User;
use App\Repositories\UserRepository;
use App\Services\User\UserIntegrityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private UserRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = app(UserRepository::class);
    }

    public function test_find_by_id_returns_user(): void
    {
        $user = User::factory()->create();

        $result = $this->repository->findById($user->id);

        $this->assertInstanceOf(User::class, $result);
        $this->assertSame($user->id, $result->id);
    }

    public function test_find_by_id_returns_null_when_user_does_not_exist(): void
    {
        $result = $this->repository->findById(999999);

        $this->assertNull($result);
    }

    public function test_find_by_nip_returns_user(): void
    {
        $user = User::factory()->create([
            'nip' => 'NIP-REPOSITORY-001',
        ]);

        $result = $this->repository->findByNip('NIP-REPOSITORY-001');

        $this->assertInstanceOf(User::class, $result);
        $this->assertSame($user->id, $result->id);
    }

    public function test_find_by_email_returns_user(): void
    {
        $user = User::factory()->create([
            'email' => 'repository@example.test',
        ]);

        $result = $this->repository->findByEmail(
            'repository@example.test'
        );

        $this->assertInstanceOf(User::class, $result);
        $this->assertSame($user->id, $result->id);
    }

    public function test_paginate_returns_paginator(): void
    {
        User::factory()->count(20)->create();

        $result = $this->repository->paginate(10);

        $this->assertSame(10, $result->perPage());
        $this->assertSame(20, $result->total());
        $this->assertCount(10, $result->items());
    }

    public function test_create_persists_user(): void
    {
        $user = $this->repository->create([
            'nip' => 'NIP-CREATE-001',
            'name' => 'Repository User',
            'email' => 'create@example.test',
            'password_hash' => 'password',
            'ecrt' => 'ecrt',
        ]);

        $integrityService = app(UserIntegrityService::class);

        $user->ecrt = $integrityService->generate($user);
        $user->save();

        $user->refresh();

        $this->assertInstanceOf(User::class, $user);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'nip' => 'NIP-CREATE-001',
            'email' => 'create@example.test',
        ]);

        $this->assertTrue(
            $integrityService->validate($user)
        );
    }

    public function test_update_persists_changes(): void
    {
        $user = User::factory()->create([
            'name' => 'Before Update',
        ]);

        $updated = $this->repository->update($user, [
            'name' => 'After Update',
        ]);

        $this->assertSame('After Update', $updated->name);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'After Update',
        ]);
    }

    public function test_delete_removes_user(): void
    {
        $user = User::factory()->create();

        $this->repository->delete($user);

        $this->assertDatabaseMissing('users', [
            'id' => $user->id,
        ]);
    }

    public function test_assign_role_attaches_role_to_user(): void
    {
        $user = User::factory()->create();
        $role = Role::factory()->create();

        $this->repository->assignRole($user, $role->id);

        $this->assertDatabaseHas('role_user', [
            'user_id' => $user->id,
            'role_id' => $role->id,
        ]);
    }

    public function test_remove_role_detaches_role_from_user(): void
    {
        $user = User::factory()->create();
        $role = Role::factory()->create();

        $user->roles()->attach($role->id);

        $this->repository->removeRole($user, $role->id);

        $this->assertDatabaseMissing('role_user', [
            'user_id' => $user->id,
            'role_id' => $role->id,
        ]);
    }

    public function test_sync_roles_replaces_existing_roles(): void
    {
        $user = User::factory()->create();

        $roleA = Role::factory()->create();
        $roleB = Role::factory()->create();
        $roleC = Role::factory()->create();

        $user->roles()->attach([
            $roleA->id,
            $roleB->id,
        ]);

        $this->repository->syncRoles(
            $user,
            [$roleB->id, $roleC->id]
        );

        $this->assertDatabaseMissing('role_user', [
            'user_id' => $user->id,
            'role_id' => $roleA->id,
        ]);

        $this->assertDatabaseHas('role_user', [
            'user_id' => $user->id,
            'role_id' => $roleB->id,
        ]);

        $this->assertDatabaseHas('role_user', [
            'user_id' => $user->id,
            'role_id' => $roleC->id,
        ]);
    }

    public function test_load_roles_eager_loads_user_roles(): void
    {
        $user = User::factory()->create();
        $role = Role::factory()->create();

        $user->roles()->attach($role->id);

        $result = $this->repository->loadRoles($user);

        $this->assertTrue(
            $result->relationLoaded('roles')
        );

        $this->assertTrue(
            $result->roles->contains('id', $role->id)
        );
    }
}
