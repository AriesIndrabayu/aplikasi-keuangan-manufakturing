<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Menu;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\Menu\StoreMenuRoleRequest;
use App\Http\Requests\Api\V1\Menu\SyncMenuRolesRequest;
use App\Http\Resources\Api\V1\Menu\MenuRoleResource;
use App\Models\Menu;
use App\Models\Role;
use App\Services\Menu\Contracts\MenuRoleServiceInterface;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;

class MenuRoleController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        private readonly MenuRoleServiceInterface $menuRoleService
    ) {
        parent::__construct($apiResponse);
    }

    public function index(Menu $menu): JsonResponse
    {
        $roles = $this->menuRoleService->getRoles($menu);

        return $this->collection(
            MenuRoleResource::collection($roles)
        );
    }

    public function store(
        StoreMenuRoleRequest $request,
        Menu $menu
    ) {
        $role = Role::query()->findOrFail(
            (int) $request->validated('role_id')
        );

        $this->menuRoleService->assign($menu, $role);

        return $this->success([
            'menu_id' => $menu->id,
            'role' => new MenuRoleResource($role),
        ]);
    }

    public function update(
        SyncMenuRolesRequest $request,
        Menu $menu
    ) {
        $roleIds = array_map(
            'intval',
            $request->validated('role_ids')
        );

        $this->menuRoleService->sync(
            $menu,
            $roleIds
        );

        $roles = $this->menuRoleService->getRoles($menu);

        return $this->success([
            'menu_id' => $menu->id,
            'roles' => MenuRoleResource::collection($roles),
        ]);
    }

    public function destroy(
        Menu $menu,
        Role $role
    ) {
        $this->menuRoleService->remove($menu, $role);

        return $this->noContent();
    }
}
