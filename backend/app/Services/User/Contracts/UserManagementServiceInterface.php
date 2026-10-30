<?php

namespace App\Services\User\Contracts;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface UserManagementServiceInterface
{
    public function findById(int $id): ?User;

    public function findByNip(string $nip): ?User;

    public function findByEmail(string $email): ?User;

    public function paginateUsers(int $perPage = 15, ?string $search = null): LengthAwarePaginator;

    public function create(array $data): User;

    public function update(User $user, array $data): User;

    public function delete(User $user): void;

    public function assignRole(User $user, int $roleId): User;

    public function removeRole(User $user, int $roleId): User;

    public function syncRoles(User $user, array $roleIds): User;

    public function loadRoles(User $user): User;
}
