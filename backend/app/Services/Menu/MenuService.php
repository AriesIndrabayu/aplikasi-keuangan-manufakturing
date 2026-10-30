<?php

declare(strict_types=1);

namespace App\Services\Menu;

use App\Exceptions\Api\BusinessException;
use App\Models\Menu;
use App\Repositories\MenuRepository;
use App\Services\Menu\Contracts\MenuServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class MenuService implements MenuServiceInterface
{
    public function __construct(
        private readonly MenuRepository $repository
    ) {}

    public function paginate(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        return $this->repository->paginate(
            $perPage,
            $search
        );
    }

    public function findById(int $id): ?Menu
    {
        return $this->repository->findById($id);
    }

    public function create(array $data): Menu
    {
        return $this->repository->create([
            'parent_id' => $data['parent_id'] ?? null,
            'code' => strtoupper(trim($data['code'])),
            'name' => $data['name'],
            'route_name' => $data['route_name'] ?? null,
            'icon' => $data['icon'] ?? null,
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $data['is_active'] ?? true,
        ]);
    }

    public function update(Menu $menu, array $data): Menu
    {
        return $this->repository->update($menu, [
            'parent_id' => $data['parent_id'] ?? null,
            'code' => strtoupper(trim($data['code'])),
            'name' => $data['name'],
            'route_name' => $data['route_name'] ?? null,
            'icon' => $data['icon'] ?? null,
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $data['is_active'] ?? true,
        ]);
    }

    public function delete(Menu $menu): bool
    {
        if ($menu->children()->exists()) {
            throw new BusinessException(
                'MENU_HAS_CHILDREN',
                403
            );
        }

        return $this->repository->delete($menu);
    }
}
