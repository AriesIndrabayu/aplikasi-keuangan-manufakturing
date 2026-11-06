<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Master;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\Master\CostCenter\StoreCostCenterRequest;
use App\Http\Requests\Api\V1\Master\CostCenter\UpdateCostCenterRequest;
use App\Http\Resources\Api\V1\Master\CostCenterResource;
use App\Services\Master\Contracts\CostCenterServiceInterface;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CostCenterController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        protected CostCenterServiceInterface $service,
    ) {
        parent::__construct($apiResponse);
    }

    public function index(Request $request): JsonResponse
    {
        $costCenters = $this->service->paginate(
            (int) $request->integer('per_page', 15),
            $request->string('search')->trim()->value()
        );

        return $this->collection(
            CostCenterResource::collection($costCenters)
        );
    }

    public function store(StoreCostCenterRequest $request): JsonResponse
    {
        $costCenter = $this->service->create(
            $request->validated()
        );

        return $this->created(
            new CostCenterResource($costCenter)
        );
    }

    public function show(int $costCenter): JsonResponse
    {
        $costCenterModel = $this->service->findById($costCenter);

        if ($costCenterModel === null) {
            abort(404);
        }

        return $this->success(
            new CostCenterResource($costCenterModel)
        );
    }

    public function update(
        UpdateCostCenterRequest $request,
        int $costCenter
    ): JsonResponse {
        $costCenterModel = $this->service->findById($costCenter);

        if ($costCenterModel === null) {
            abort(404);
        }

        $costCenterModel = $this->service->update(
            $costCenterModel,
            $request->validated()
        );

        return $this->success(
            new CostCenterResource($costCenterModel)
        );
    }

    public function destroy(int $costCenter): Response
    {
        $costCenterModel = $this->service->findById($costCenter);

        if ($costCenterModel === null) {
            abort(404);
        }

        $this->service->delete($costCenterModel);

        return $this->noContent();
    }

    public function trashed(Request $request): JsonResponse
    {
        $costCenters = $this->service->paginateTrashed(
            (int) $request->integer('per_page', 15),
            $request->string('search')->trim()->value()
        );

        return $this->collection(
            CostCenterResource::collection($costCenters)
        );
    }

    public function restore(int $costCenter): JsonResponse
    {
        $costCenterModel = $this->service->findTrashedById($costCenter);

        if ($costCenterModel === null) {
            abort(404);
        }

        $this->service->restore($costCenterModel);

        $costCenterModel->refresh();

        return $this->success(
            new CostCenterResource($costCenterModel)
        );
    }

    public function forceDestroy(int $costCenter): Response
    {
        $costCenterModel = $this->service->findTrashedById($costCenter);

        if ($costCenterModel === null) {
            abort(404);
        }

        $this->service->forceDelete($costCenterModel);

        return $this->noContent();
    }
}
