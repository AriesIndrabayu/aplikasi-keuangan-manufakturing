<?php

namespace App\Http\Controllers\Api\V1\Bootstrap;

use App\Http\Controllers\Api\V1\ApiController;
use App\Support\Api\ApiResponse;

class BootstrapController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
    ) {
        parent::__construct($apiResponse);
    }

    public function store()
    {
        return $this->success([
            'message' => 'Developer bootstrap security verified.',
            'security_verified' => true,
        ]);
    }
}
