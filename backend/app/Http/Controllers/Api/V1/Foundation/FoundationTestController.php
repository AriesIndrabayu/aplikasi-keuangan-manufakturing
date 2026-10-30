<?php

namespace App\Http\Controllers\Api\V1\Foundation;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\Foundation\FoundationTestRequest;
use App\Http\Resources\Api\V1\Foundation\FoundationTestResource;
use App\Services\Foundation\FoundationTestService;
use App\Support\Api\ApiResponse;

class FoundationTestController extends ApiController
{
    public function __construct(
        private FoundationTestService $service,
        ApiResponse $apiResponse,
    ) {
        parent::__construct($apiResponse);
    }

    public function store(FoundationTestRequest $request)
    {
        $data = [
            'message' => $request->validated('message'),
            'processed' => true,
        ];

        return $this->success(
            FoundationTestResource::make($data)
        );
    }
}
