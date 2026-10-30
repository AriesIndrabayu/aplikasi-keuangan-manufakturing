<?php

namespace App\Repositories\Contracts;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface UserRepositoryInterface
{
    public function findById(int $id): ?User;

    public function findByNip(string $nip): ?User;

    public function findByEmail(string $email): ?User;

    public function paginateUsers(int $perPage = 15, ?string $search = null): LengthAwarePaginator;

    public function create(array $attributes): User;

    public function update(User $user, array $attributes): User;

    public function delete(User $user): void;

    public function assignRole(User $user, int $roleId): void;

    public function removeRole(User $user, int $roleId): void;

    public function syncRoles(User $user, array $roleIds): void;

    public function loadRoles(User $user): User;
}
