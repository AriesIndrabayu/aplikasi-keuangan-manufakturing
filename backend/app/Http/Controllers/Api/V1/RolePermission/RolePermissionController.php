<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\RolePermission;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\RolePermission\AssignRolePermissionRequest;
use App\Http\Requests\Api\V1\RolePermission\SyncRolePermissionRequest;
use App\Http\Resources\Api\V1\Permission\RolePermissionResource;
use App\Models\Role;
use App\Services\RolePermission\Contracts\RolePermissionServiceInterface;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;

final class RolePermissionController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        private readonly RolePermissionServiceInterface $service,
    ) {
        parent::__construct($apiResponse);
    }

    public function index(Role $role): JsonResponse
    {
        return $this->collection(
            RolePermissionResource::collection(
                $this->service->getPermissions($role)
            )
        );
    }

    public function store(
        AssignRolePermissionRequest $request,
        Role $role
    ) {
        return $this->collection(
            RolePermissionResource::collection(
                $this->service->assign(
                    $role,
                    (int) $request->integer('permission_id')
                )
            )
        );
    }

    public function update(
        SyncRolePermissionRequest $request,
        Role $role
    ) {
        return $this->collection(
            RolePermissionResource::collection(
                $this->service->sync(
                    $role,
                    $request->input('permission_ids', [])
                )
            )
        );
    }

    public function destroy(
        Role $role,
        int $permission
    ) {
        return $this->collection(
            RolePermissionResource::collection(
                $this->service->remove(
                    $role,
                    $permission
                )
            )
        );
    }
}
