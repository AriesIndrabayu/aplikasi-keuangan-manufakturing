<?php

namespace App\Http\Controllers\Api\V1\Foundation;

use App\Http\Controllers\Api\V1\ApiController;
use App\Support\Api\ApiResponse;

class FoundationNoContentTestController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
    ) {
        parent::__construct($apiResponse);
    }

    public function destroy()
    {
        return $this->noContent();
    }
}
