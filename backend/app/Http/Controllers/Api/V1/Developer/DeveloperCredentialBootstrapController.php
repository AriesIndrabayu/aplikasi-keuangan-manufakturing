<?php

namespace App\Http\Controllers\Api\V1\Developer;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\Developer\DeveloperCredentialBootstrapRequest;
use App\Services\Developer\DeveloperCredentialBootstrapService;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;

class DeveloperCredentialBootstrapController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        private readonly DeveloperCredentialBootstrapService $service,
    ) {
        parent::__construct($apiResponse);
    }

    public function store(
        DeveloperCredentialBootstrapRequest $request
    ): JsonResponse {
        $credential = $this->service->execute(
            $request->validated()
        );

        return $this->created([
            'developer_key' => $credential->developer_key,
            'name' => $credential->name,
            'is_active' => $credential->is_active,
        ]);
    }
}
