<?php

declare(strict_types=1);

namespace App\Services\Menu;

use App\Exceptions\Api\BusinessException;
use App\Models\Menu;
use App\Models\Role;
use App\Repositories\MenuRoleRepository;
use App\Services\Menu\Contracts\MenuRoleServiceInterface;
use Illuminate\Database\Eloquent\Collection;

class MenuRoleService implements MenuRoleServiceInterface
{
    public function __construct(
        private readonly MenuRoleRepository $repository
    ) {}

    public function getRoles(Menu $menu): Collection
    {
        return $this->repository->getRoles($menu);
    }

    public function assign(Menu $menu, Role $role): void
    {
        $this->ensureRoleIsAssignable($role);

        $this->repository->assign($menu, $role);
    }

    public function sync(Menu $menu, array $roleIds): void
    {
        $roles = Role::query()
            ->whereIn('id', $roleIds)
            ->get();

        $this->ensureAllRolesExist($roleIds, $roles);

        foreach ($roles as $role) {
            $this->ensureRoleIsAssignable($role);
        }

        $this->repository->sync($menu, $roleIds);
    }

    public function remove(Menu $menu, Role $role): void
    {
        $this->ensureRoleIsAssignable($role);

        $this->repository->remove($menu, $role);
    }

    private function ensureRoleIsAssignable(Role $role): void
    {
        if ($role->isSuperAdmin()) {
            throw new BusinessException(
                'SUPER_ADMIN_ROLE_PROTECTED',
                403
            );
        }
    }

    private function ensureAllRolesExist(
        array $roleIds,
        Collection $roles
    ): void {
        if (count($roleIds) !== $roles->count()) {
            throw new BusinessException(
                'RESOURCE_NOT_FOUND',
                404
            );
        }
    }
}
