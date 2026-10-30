<?php

namespace Tests\Unit\Services\User;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\User\Contracts\UserManagementServiceInterface;
use App\Services\User\UserIntegrityService;
use App\Services\User\UserManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class UserManagementServiceTest extends TestCase
{
    use RefreshDatabase;

    private MockInterface&UserRepositoryInterface $repository;

    private MockInterface&UserIntegrityService $integrityService;

    private UserManagementService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = Mockery::mock(
            UserRepositoryInterface::class
        );

        $this->integrityService = Mockery::mock(
            UserIntegrityService::class
        );

        $this->service = new UserManagementService(
            $this->repository,
            $this->integrityService
        );
    }

    protected function tearDown(): void
    {
        Mockery::close();

        parent::tearDown();
    }

    public function test_find_by_id_delegates_to_repository(): void
    {
        $user = new User;

        $this->repository
            ->shouldReceive('findById')
            ->once()
            ->with(1)
            ->andReturn($user);

        $result = $this->service->findById(1);

        $this->assertSame($user, $result);
    }

    public function test_find_by_nip_delegates_to_repository(): void
    {
        $user = new User;

        $this->repository
            ->shouldReceive('findByNip')
            ->once()
            ->with('NIP-001')
            ->andReturn($user);

        $result = $this->service->findByNip('NIP-001');

        $this->assertSame($user, $result);
    }

    public function test_find_by_email_delegates_to_repository(): void
    {
        $user = new User;

        $this->repository
            ->shouldReceive('findByEmail')
            ->once()
            ->with('user@example.test')
            ->andReturn($user);

        $result = $this->service->findByEmail(
            'user@example.test'
        );

        $this->assertSame($user, $result);
    }

    public function test_paginate_delegates_to_repository(): void
    {
        $paginator = new LengthAwarePaginator(
            [],
            0,
            15
        );

        $this->repository
            ->shouldReceive('paginate')
            ->once()
            ->with(15)
            ->andReturn($paginator);

        $result = $this->service->paginate();

        $this->assertSame($paginator, $result);
    }

    public function test_paginate_accepts_custom_per_page(): void
    {
        $paginator = new LengthAwarePaginator(
            [],
            0,
            25
        );

        $this->repository
            ->shouldReceive('paginate')
            ->once()
            ->with(25)
            ->andReturn($paginator);

        $result = $this->service->paginate(25);

        $this->assertSame($paginator, $result);
    }

    public function test_create_refreshes_and_persists_ecrt(): void
    {
        $data = [
            'nip' => 'NIP-SERVICE-001',
            'name' => 'Service User',
            'email' => 'service@example.test',
            'password_hash' => 'password',
            'ecrt' => 'initial-ecrt',
        ];

        $user = User::query()->create($data);

        $this->repository
            ->shouldReceive('create')
            ->once()
            ->with($data)
            ->andReturn($user);

        $this->integrityService
            ->shouldReceive('refresh')
            ->once()
            ->with($user)
            ->andReturnUsing(function (User $user): string {
                $user->ecrt = 'refreshed-ecrt';

                return 'refreshed-ecrt';
            });

        $result = $this->service->create($data);

        $this->assertInstanceOf(User::class, $result);
        $this->assertSame($user->id, $result->id);
        $this->assertSame(
            'refreshed-ecrt',
            $result->ecrt
        );

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'ecrt' => 'refreshed-ecrt',
        ]);
    }

    public function test_update_refreshes_and_persists_ecrt(): void
    {
        $user = User::factory()->create([
            'name' => 'Before Update',
        ]);

        $updatedUser = $user->replicate();

        $updatedUser->id = $user->id;
        $updatedUser->exists = true;
        $updatedUser->name = 'After Update';

        $data = [
            'name' => 'After Update',
        ];

        $this->repository
            ->shouldReceive('update')
            ->once()
            ->with($user, $data)
            ->andReturn($updatedUser);

        $this->integrityService
            ->shouldReceive('refresh')
            ->once()
            ->with($updatedUser)
            ->andReturnUsing(function (User $user): string {
                $user->ecrt = 'updated-ecrt';

                return 'updated-ecrt';
            });

        $result = $this->service->update(
            $user,
            $data
        );

        $this->assertInstanceOf(User::class, $result);

        $this->assertSame(
            'After Update',
            $result->name
        );

        $this->assertSame(
            'updated-ecrt',
            $result->ecrt
        );

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'After Update',
            'ecrt' => 'updated-ecrt',
        ]);
    }

    public function test_delete_delegates_to_repository(): void
    {
        $user = new User;

        $this->repository
            ->shouldReceive('delete')
            ->once()
            ->with($user);

        $result = $this->service->delete($user);

        $this->assertNull($result);
    }

    public function test_assign_role_delegates_and_loads_roles(): void
    {
        $user = new User;

        $this->repository
            ->shouldReceive('assignRole')
            ->once()
            ->with($user, 10);

        $this->repository
            ->shouldReceive('loadRoles')
            ->once()
            ->with($user)
            ->andReturn($user);

        $result = $this->service->assignRole(
            $user,
            10
        );

        $this->assertSame($user, $result);
    }

    public function test_remove_role_delegates_and_loads_roles(): void
    {
        $user = new User;

        $this->repository
            ->shouldReceive('removeRole')
            ->once()
            ->with($user, 10);

        $this->repository
            ->shouldReceive('loadRoles')
            ->once()
            ->with($user)
            ->andReturn($user);

        $result = $this->service->removeRole(
            $user,
            10
        );

        $this->assertSame($user, $result);
    }

    public function test_sync_roles_delegates_and_loads_roles(): void
    {
        $user = new User;

        $roleIds = [1, 2, 3];

        $this->repository
            ->shouldReceive('syncRoles')
            ->once()
            ->with($user, $roleIds);

        $this->repository
            ->shouldReceive('loadRoles')
            ->once()
            ->with($user)
            ->andReturn($user);

        $result = $this->service->syncRoles(
            $user,
            $roleIds
        );

        $this->assertSame($user, $result);
    }

    public function test_load_roles_delegates_to_repository(): void
    {
        $user = new User;

        $this->repository
            ->shouldReceive('loadRoles')
            ->once()
            ->with($user)
            ->andReturn($user);

        $result = $this->service->loadRoles($user);

        $this->assertSame($user, $result);
    }

    public function test_service_implements_contract(): void
    {
        $this->assertInstanceOf(
            UserManagementServiceInterface::class,
            $this->service
        );
    }
}
