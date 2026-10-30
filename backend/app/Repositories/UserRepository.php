<?php

namespace App\Repositories;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class UserRepository implements UserRepositoryInterface
{
    public function findById(int $id): ?User
    {
        return User::query()
            ->where('is_developer', false)
            ->find($id);
    }

    public function findByNip(string $nip): ?User
    {
        return User::query()
            ->where('is_developer', false)
            ->where('nip', $nip)
            ->first();
    }

    public function findByEmail(string $email): ?User
    {
        return User::query()
            ->where('is_developer', false)
            ->where('email', $email)
            ->first();
    }

    /**
     * Paginate regular users for User Management.
     *
     * Developer accounts are intentionally excluded from
     * normal user listings.
     */
    public function paginateUsers(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        // return User::query()
        //     ->where('is_developer', false)
        //     ->paginate($perPage);
        return User::query()
            ->where('is_developer', false)
            ->when($search, function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('nip', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->paginate($perPage);
    }

    /**
     * Create a regular user.
     *
     * Developer account provisioning must not be performed
     * through the normal User Repository.
     */
    public function create(array $attributes): User
    {
        unset($attributes['is_developer']);

        return User::query()->create($attributes);
    }

    public function update(User $user, array $attributes): User
    {
        unset($attributes['is_developer']);

        $user->update($attributes);

        return $user->refresh();
    }

    public function delete(User $user): void
    {
        $user->delete();
    }

    public function assignRole(User $user, int $roleId): void
    {
        $user->roles()->syncWithoutDetaching([$roleId]);
    }

    public function removeRole(User $user, int $roleId): void
    {
        $user->roles()->detach($roleId);
    }

    public function syncRoles(User $user, array $roleIds): void
    {
        $user->roles()->sync($roleIds);
    }

    public function loadRoles(User $user): User
    {
        return $user->load('roles');
    }
}
