<?php

namespace App\Http\Controllers\Api\V1\Authorization;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\Authorization\SuperAdminBootstrapRequest;
use App\Http\Resources\Api\V1\User\UserResource;
use App\Models\User;
use App\Services\Authorization\SuperAdminBootstrapService;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class SuperAdminBootstrapController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        private readonly SuperAdminBootstrapService $service,
    ) {
        parent::__construct($apiResponse);
    }

    /**
     * Create a Super Admin account.
     *
     * The generated password is never returned to the requester.
     * It is delivered only to the user's email address.
     */
    public function store(
        SuperAdminBootstrapRequest $request
    ): JsonResponse {
        $user = $this->service->execute(
            $request->validated()
        );

        return $this->created(
            new UserResource($user)
        );
    }

    public function destroy(User $user): Response
    {
        $this->service->delete($user);

        return $this->noContent();
    }
}
