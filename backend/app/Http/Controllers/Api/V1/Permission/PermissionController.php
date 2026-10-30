<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Permission;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\Permission\StorePermissionRequest;
use App\Http\Requests\Api\V1\Permission\UpdatePermissionRequest;
use App\Http\Resources\Api\V1\Permission\PermissionResource;
use App\Services\Permission\Contracts\PermissionServiceInterface;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PermissionController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        private readonly PermissionServiceInterface $permissionService
    ) {
        parent::__construct($apiResponse);
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->integer('per_page', 15);
        $search = $request->string('search')->toString();

        $permissions = $this->permissionService->paginate(
            perPage: $perPage,
            search: $search !== '' ? $search : null
        );

        return $this->collection(
            PermissionResource::collection($permissions)
        );
    }

    public function store(
        StorePermissionRequest $request
    ): JsonResponse {
        $permission = $this->permissionService->create(
            $request->validated()
        );

        return $this->created(
            new PermissionResource($permission)
        );
    }

    public function show(int $permission): JsonResponse
    {
        $permissionModel = $this->permissionService->findById(
            $permission
        );

        return $this->success(
            new PermissionResource($permissionModel)
        );
    }

    public function update(
        UpdatePermissionRequest $request,
        int $permission
    ): JsonResponse {
        $permissionModel = $this->permissionService->findById(
            $permission
        );

        $permissionModel = $this->permissionService->update(
            $permissionModel,
            $request->validated()
        );

        return $this->success(
            new PermissionResource($permissionModel)
        );
    }

    public function destroy(int $permission): Response
    {
        $permissionModel = $this->permissionService->findById(
            $permission
        );

        $this->permissionService->delete($permissionModel);

        return $this->noContent();
    }

    public function trashed(Request $request): JsonResponse
    {
        $perPage = (int) $request->integer('per_page', 15);
        $search = $request->string('search')->toString();

        $permissions = $this->permissionService->paginateTrashed(
            perPage: $perPage,
            search: $search !== '' ? $search : null
        );

        return $this->collection(
            PermissionResource::collection($permissions)
        );
    }

    public function restore(int $permission): JsonResponse
    {
        $permissionModel = $this->permissionService->findTrashedById(
            $permission
        );

        $this->permissionService->restore($permissionModel);

        return $this->success(
            new PermissionResource(
                $this->permissionService->findById($permission)
            )
        );
    }

    public function forceDestroy(int $permission): Response
    {
        $permissionModel = $this->permissionService->findTrashedById(
            $permission
        );

        $this->permissionService->forceDelete($permissionModel);

        return $this->noContent();
    }
}
