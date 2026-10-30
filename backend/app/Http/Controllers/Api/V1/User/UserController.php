<?php

namespace App\Http\Controllers\Api\V1\User;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\User\AssignUserRoleRequest;
use App\Http\Requests\Api\V1\User\StoreUserRequest;
use App\Http\Requests\Api\V1\User\SyncUserRolesRequest;
use App\Http\Requests\Api\V1\User\UpdateUserRequest;
use App\Http\Resources\Api\V1\User\UserResource;
use App\Services\User\Contracts\UserManagementServiceInterface;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        protected UserManagementServiceInterface $service,
    ) {
        parent::__construct($apiResponse);
    }

    public function index(Request $request): JsonResponse
    {
        $users = $this->service->paginateUsers(
            (int) request()->integer('per_page', 15),
            $request->string('search')->trim()->value()
        );

        return $this->collection(
            UserResource::collection($users)
        );
    }

    public function show(int $user): JsonResponse
    {
        $userModel = $this->service->findById($user);

        if ($userModel === null) {
            abort(404);
        }

        $userModel = $this->service->loadRoles($userModel);

        return $this->success(
            new UserResource($userModel)
        );
    }

    public function store(StoreUserRequest $request): JsonResponse
    {

        $user = $this->service->create($request->validated());

        return $this->created(
            new UserResource($user)
        );
    }

    public function update(
        UpdateUserRequest $request,
        int $user
    ): JsonResponse {
        $userModel = $this->service->findById($user);

        if ($userModel === null) {
            abort(404);
        }

        $data = $request->validated();

        $userModel = $this->service->update(
            $userModel,
            $data
        );

        $userModel = $this->service->loadRoles($userModel);

        return $this->success(
            new UserResource($userModel)
        );
    }

    public function destroy(int $user)
    {
        $userModel = $this->service->findById($user);

        if ($userModel === null) {
            abort(404);
        }

        $this->service->delete($userModel);

        return $this->noContent();
    }

    public function assignRole(
        AssignUserRoleRequest $request,
        int $user
    ): JsonResponse {
        $userModel = $this->service->findById($user);

        if ($userModel === null) {
            abort(404);
        }

        $userModel = $this->service->assignRole(
            $userModel,
            (int) $request->validated('role_id')
        );

        return $this->success(
            new UserResource($userModel)
        );
    }

    public function removeRole(
        int $user,
        int $role
    ): JsonResponse {
        $userModel = $this->service->findById($user);

        if ($userModel === null) {
            abort(404);
        }

        $userModel = $this->service->removeRole(
            $userModel,
            $role
        );

        return $this->success(
            new UserResource($userModel)
        );
    }

    public function syncRoles(
        SyncUserRolesRequest $request,
        int $user
    ): JsonResponse {
        $userModel = $this->service->findById($user);

        if ($userModel === null) {
            abort(404);
        }

        $userModel = $this->service->syncRoles(
            $userModel,
            $request->validated('role_ids')
        );

        return $this->success(
            new UserResource($userModel)
        );
    }
}
