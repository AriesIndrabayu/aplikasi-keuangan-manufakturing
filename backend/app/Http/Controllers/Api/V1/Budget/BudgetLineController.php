<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Budget;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\Budget\StoreBudgetLineRequest;
use App\Http\Requests\Api\V1\Budget\UpdateBudgetLineRequest;
use App\Http\Resources\Api\V1\Budget\BudgetLineResource;
use App\Services\Budget\Contracts\BudgetLineServiceInterface;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;

class BudgetLineController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        private readonly BudgetLineServiceInterface $service
    ) {
        parent::__construct($apiResponse);
    }

    public function index(Request $request, int $budget)
    {
        return $this->collection(
            BudgetLineResource::collection(
                $this->service->paginateByBudget(
                    $budget,
                    (int) $request->input('per_page', 15)
                )
            )
        );
    }

    public function store(StoreBudgetLineRequest $request, int $budget)
    {
        return $this->created(
            new BudgetLineResource(
                $this->service->create($budget, $request->validated())
            )
        );
    }

    public function update(
        UpdateBudgetLineRequest $request,
        int $budget,
        int $line
    ) {
        return $this->success(
            new BudgetLineResource(
                $this->service->update($budget, $line, $request->validated())
            )
        );
    }

    public function destroy(int $budget, int $line)
    {
        $this->service->delete($budget, $line);

        return $this->noContent();
    }
}
