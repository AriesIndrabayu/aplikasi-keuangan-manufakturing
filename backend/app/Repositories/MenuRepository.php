<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Menu;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class MenuRepository
{
    public function paginate(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        return Menu::query()
            ->with('parent')
            ->when(
                $search !== null && $search !== '',
                function ($query) use ($search) {
                    $query->where(function ($query) use ($search) {
                        $query->where('code', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%")
                            ->orWhere('route_name', 'like', "%{$search}%");
                    });
                }
            )
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate($perPage);
    }

    public function findById(int $id): ?Menu
    {
        return Menu::query()
            ->with(['parent', 'children'])
            ->find($id);
    }

    public function create(array $data): Menu
    {
        return Menu::query()->create($data);
    }

    public function update(Menu $menu, array $data): Menu
    {
        $menu->update($data);

        return $menu->refresh();
    }

    public function delete(Menu $menu): bool
    {
        return $menu->delete();
    }

    public function findParentById(int $id): ?Menu
    {
        return Menu::query()->find($id);
    }
}
