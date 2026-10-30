<?php

namespace App\Http\Controllers\Api\V1\Developer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Developer\DeveloperLoginRequest;
use App\Services\Developer\DeveloperAuthenticationService;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;

class DeveloperLoginController extends Controller
{
    public function __construct(
        private readonly DeveloperAuthenticationService $authenticationService,
        private readonly ApiResponse $apiResponse,
    ) {}

    public function store(DeveloperLoginRequest $request): JsonResponse
    {
        $identity = $this->authenticationService->authenticate(
            developerKey: $request->validated('developer_key'),
            password: $request->validated('password'),
        );

        return $this->apiResponse->success([
            'developer' => $identity,
        ]);
    }
}
