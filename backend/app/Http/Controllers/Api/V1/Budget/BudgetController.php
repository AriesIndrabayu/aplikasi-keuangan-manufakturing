<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Budget;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\Budget\StoreBudgetRequest;
use App\Http\Requests\Api\V1\Budget\UpdateBudgetRequest;
use App\Http\Resources\Api\V1\Budget\BudgetResource;
use App\Services\Budget\Contracts\BudgetServiceInterface;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;

class BudgetController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        private readonly BudgetServiceInterface $service
    ) {
        parent::__construct($apiResponse);
    }

    public function index(Request $request)
    {
        return $this->collection(
            BudgetResource::collection(
                $this->service->paginate(
                    (int) $request->input('per_page', 15),
                    $request->input('search')
                )
            )
        );
    }

    public function store(StoreBudgetRequest $request)
    {
        return $this->created(
            new BudgetResource(
                $this->service->create($request->validated())
            )
        );
    }

    public function show(int $budget)
    {
        $item = $this->service->findById($budget);
        abort_if($item === null, 404);

        return $this->success(new BudgetResource($item));
    }

    public function update(UpdateBudgetRequest $request, int $budget)
    {
        $item = $this->service->findById($budget);
        abort_if($item === null, 404);

        return $this->success(
            new BudgetResource(
                $this->service->update($item, $request->validated())
            )
        );
    }

    public function destroy(int $budget)
    {
        $item = $this->service->findById($budget);
        abort_if($item === null, 404);

        $this->service->delete($item);

        return $this->noContent();
    }

    public function trashed(Request $request)
    {
        return $this->collection(
            BudgetResource::collection(
                $this->service->paginateTrashed(
                    (int) $request->input('per_page', 15),
                    $request->input('search')
                )
            )
        );
    }

    public function restore(int $budget)
    {
        $item = $this->service->findByIdWithTrashed($budget);
        abort_if($item === null, 404);

        $this->service->restore($item);

        $restored = $this->service->findById($budget);
        abort_if($restored === null, 404);

        return $this->success(new BudgetResource($restored));
    }

    public function forceDelete(int $budget)
    {
        $item = $this->service->findByIdWithTrashed($budget);
        abort_if($item === null, 404);

        $this->service->forceDelete($item);

        return $this->noContent();
    }
}
