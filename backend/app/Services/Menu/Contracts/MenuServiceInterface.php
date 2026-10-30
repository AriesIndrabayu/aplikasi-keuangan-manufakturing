<?php

declare(strict_types=1);

namespace App\Services\Menu\Contracts;

use App\Models\Menu;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface MenuServiceInterface
{
    public function paginate(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator;

    public function findById(int $id): ?Menu;

    public function create(array $data): Menu;

    public function update(Menu $menu, array $data): Menu;

    public function delete(Menu $menu): bool;
}
