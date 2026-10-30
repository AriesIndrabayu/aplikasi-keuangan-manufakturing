<?php

namespace App\Http\Controllers\Api\V1\Developer;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\Developer\DeveloperSeedRequest;
use App\Http\Resources\Api\V1\User\UserResource;
use App\Services\Developer\DeveloperSeedService;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;

class DeveloperSeedController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        private readonly DeveloperSeedService $developerSeedService,
    ) {
        parent::__construct($apiResponse);
    }

    public function store(
        DeveloperSeedRequest $request
    ): JsonResponse {
        $developer = $this->developerSeedService->execute(
            $request->validated()
        );

        return $this->created(
            new UserResource($developer)
        );
    }
}
