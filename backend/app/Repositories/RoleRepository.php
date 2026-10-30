<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Role;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class RoleRepository
{
    /**
     * Paginate roles.
     */
    public function paginate(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        return Role::query()
            ->when(
                $search !== null && $search !== '',
                function ($query) use ($search) {
                    $query->where(function ($query) use ($search) {
                        $query->where('code', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%")
                            ->orWhere('description', 'like', "%{$search}%");
                    });
                }
            )
            ->orderBy('id')
            ->paginate($perPage);
    }

    /**
     * Find role by ID.
     */
    public function findById(int $id): ?Role
    {
        return Role::query()->find($id);
    }

    public function create(array $data): Role
    {
        return Role::query()->create($data);
    }

    public function update(Role $role, array $data): Role
    {
        $role->update($data);

        return $role->refresh();
    }

    /**
     * Paginate soft-deleted roles.
     */
    public function paginateTrashed(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        return Role::onlyTrashed()
            ->when(
                $search !== null && $search !== '',
                function ($query) use ($search) {
                    $query->where(function ($query) use ($search) {
                        $query->where('code', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%")
                            ->orWhere('description', 'like', "%{$search}%");
                    });
                }
            )
            ->orderBy('deleted_at', 'desc')
            ->paginate($perPage);
    }

    /**
     * Find a soft-deleted role by ID.
     */
    public function findTrashedById(int $id): ?Role
    {
        return Role::onlyTrashed()->find($id);
    }

    /**
     * Soft-delete a role.
     */
    public function delete(Role $role): bool
    {
        return $role->delete();
    }

    /**
     * Restore a soft-deleted role.
     */
    public function restore(Role $role): bool
    {
        return $role->restore();
    }

    public function forceDelete(Role $role): bool
    {
        return $role->forceDelete();
    }
}
