<?php

declare(strict_types=1);

namespace App\Services\Role;

use App\Exceptions\Api\BusinessException;
use App\Models\Role;
use App\Repositories\RoleRepository;
use App\Services\Role\Contracts\RoleServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class RoleService implements RoleServiceInterface
{
    public function __construct(
        private readonly RoleRepository $repository,
    ) {}

    /**
     * Get paginated roles.
     */
    public function paginate(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        return $this->repository->paginate($perPage, $search);
    }

    public function findById(int $id): ?Role
    {
        return $this->repository->findById($id);
    }

    public function create(array $data): Role
    {
        $code = strtoupper(trim($data['code']));

        if ($code === 'SUPER_ADMIN') {
            throw new BusinessException(
                errorCode: 'SUPER_ADMIN_ROLE_PROTECTED',
                status: 403,
            );
        }

        return $this->repository->create([
            'code' => $code,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
        ]);
    }

    public function update(Role $role, array $data): Role
    {
        if ($role->code === 'SUPER_ADMIN') {
            throw new BusinessException(
                errorCode: 'SUPER_ADMIN_ROLE_PROTECTED',
                status: 403
            );
        }

        $code = strtoupper(trim($data['code']));

        if ($code === 'SUPER_ADMIN') {
            throw new BusinessException(
                errorCode: 'SUPER_ADMIN_ROLE_PROTECTED',
                status: 403
            );
        }

        return $this->repository->update($role, [
            'code' => $code,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
        ]);
    }

    public function delete(Role $role): bool
    {
        if ($role->isSuperAdmin()) {
            throw new BusinessException(
                errorCode: 'SUPER_ADMIN_ROLE_PROTECTED',
                status: 403,
            );
        }

        return $this->repository->delete($role);
    }

    public function paginateTrashed(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        return $this->repository->paginateTrashed(
            $perPage,
            $search
        );
    }

    public function findTrashedById(int $id): ?Role
    {
        return $this->repository->findTrashedById($id);
    }

    public function restore(Role $role): bool
    {
        if ($role->isSuperAdmin()) {
            throw new BusinessException(
                errorCode: 'SUPER_ADMIN_ROLE_PROTECTED',
                status: 403,
            );
        }

        return $this->repository->restore($role);
    }

    public function forceDelete(Role $role): bool
    {
        if ($role->isSuperAdmin()) {
            throw new BusinessException(
                errorCode: 'SUPER_ADMIN_ROLE_PROTECTED',
                status: 403
            );
        }

        return $this->repository->forceDelete($role);
    }
}
