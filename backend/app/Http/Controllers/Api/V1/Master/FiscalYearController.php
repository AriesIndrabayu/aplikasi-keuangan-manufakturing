<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Master;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\Master\FiscalYear\StoreFiscalYearRequest;
use App\Http\Requests\Api\V1\Master\FiscalYear\UpdateFiscalYearRequest;
use App\Http\Resources\Api\V1\Master\FiscalYearResource;
use App\Services\Master\Contracts\FiscalYearServiceInterface;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;

class FiscalYearController extends ApiController
{
    public function __construct(ApiResponse $apiResponse, private readonly FiscalYearServiceInterface $service)
    {
        parent::__construct($apiResponse);
    }

    public function index(Request $request)
    {
        return $this->collection(FiscalYearResource::collection($this->service->paginate((int) $request->input('per_page', 15), $request->input('search'))));
    }

    public function store(StoreFiscalYearRequest $request)
    {
        return $this->created(new FiscalYearResource($this->service->create($request->validated())));
    }

    public function show(int $fiscal_year)
    {
        $item = $this->service->findById($fiscal_year);
        abort_if($item === null, 404);

        return $this->success(new FiscalYearResource($item));
    }

    public function update(UpdateFiscalYearRequest $request, int $fiscal_year)
    {
        $item = $this->service->findById($fiscal_year);
        abort_if($item === null, 404);

        return $this->success(new FiscalYearResource($this->service->update($item, $request->validated())));
    }

    public function destroy(int $fiscal_year)
    {
        $item = $this->service->findById($fiscal_year);
        abort_if($item === null, 404);
        $this->service->delete($item);

        return $this->noContent();
    }

    public function trashed(Request $request)
    {
        return $this->collection(FiscalYearResource::collection($this->service->paginateTrashed((int) $request->input('per_page', 15), $request->input('search'))));
    }

    public function restore(int $fiscal_year)
    {
        $item = $this->service->findTrashedById($fiscal_year);
        abort_if($item === null, 404);
        $this->service->restore($item);

        return $this->success(new FiscalYearResource($item->refresh()));
    }

    public function forceDestroy(int $fiscal_year)
    {
        $item = $this->service->findTrashedById($fiscal_year);
        abort_if($item === null, 404);
        $this->service->forceDelete($item);

        return $this->noContent();
    }
}
