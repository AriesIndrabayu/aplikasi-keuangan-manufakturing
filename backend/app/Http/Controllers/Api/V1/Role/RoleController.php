<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Role;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\Role\StoreRoleRequest;
use App\Http\Requests\Api\V1\Role\UpdateRoleRequest;
use App\Http\Resources\Api\V1\Role\RoleResource;
use App\Services\Role\Contracts\RoleServiceInterface;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class RoleController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        protected RoleServiceInterface $service,
    ) {
        parent::__construct($apiResponse);
    }

    /**
     * Display a listing of roles.
     */
    public function index(Request $request): JsonResponse
    {
        $roles = $this->service->paginate(
            (int) $request->integer('per_page', 15),
            $request->string('search')->trim()->value()
        );

        return $this->collection(
            RoleResource::collection($roles)
        );
    }

    /**
     * Store a newly created role.
     */
    public function store(StoreRoleRequest $request): JsonResponse
    {
        $role = $this->service->create(
            $request->validated()
        );

        return $this->created(
            new RoleResource($role)
        );
    }

    /**
     * Display the specified role.
     */
    public function show(int $role): JsonResponse
    {
        $roleModel = $this->service->findById($role);

        if ($roleModel === null) {
            abort(404);
        }

        return $this->success(
            new RoleResource($roleModel)
        );
    }

    public function update(
        UpdateRoleRequest $request,
        int $role
    ): JsonResponse {
        $roleModel = $this->service->findById($role);

        if ($roleModel === null) {
            abort(404);
        }

        $roleModel = $this->service->update(
            $roleModel,
            $request->validated()
        );

        return $this->success(
            new RoleResource($roleModel)
        );
    }

    public function destroy(int $role): Response
    {
        $roleModel = $this->service->findById($role);

        if ($roleModel === null) {
            abort(404);
        }

        $this->service->delete($roleModel);

        return $this->noContent();
    }

    public function trashed(Request $request): JsonResponse
    {
        $roles = $this->service->paginateTrashed(
            (int) $request->integer('per_page', 15),
            $request->string('search')->trim()->value()
        );

        return $this->collection(
            RoleResource::collection($roles)
        );
    }

    public function restore(int $role): JsonResponse
    {
        $roleModel = $this->service->findTrashedById($role);

        if ($roleModel === null) {
            abort(404);
        }

        $this->service->restore($roleModel);

        $roleModel->refresh();

        return $this->success(
            new RoleResource($roleModel)
        );
    }

    public function forceDestroy(int $role): Response
    {
        $roleModel = $this->service->findTrashedById($role);

        if ($roleModel === null) {
            abort(404);
        }

        $this->service->forceDelete($roleModel);

        return $this->noContent();
    }
}
