<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Dashboard;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\Dashboard\DashboardRequest;
use App\Services\Dashboard\Contracts\DashboardServiceInterface;
use App\Support\Api\ApiResponse;

class DashboardController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        private readonly DashboardServiceInterface $service
    ) {
        parent::__construct($apiResponse);
    }

    /**
     * Display financial dashboard summary.
     */
    public function index(DashboardRequest $request)
    {
        $data = $this->service->getDashboardData(
            $request->user(),
            $request->validated()
        );

        return $this->success($data);
    }
}
