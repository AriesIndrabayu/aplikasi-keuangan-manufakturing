<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Master;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\Master\TaxCode\StoreTaxCodeRequest;
use App\Http\Requests\Api\V1\Master\TaxCode\UpdateTaxCodeRequest;
use App\Http\Resources\Api\V1\Master\TaxCodeResource;
use App\Services\Master\Contracts\TaxCodeServiceInterface;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;

class TaxCodeController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        private readonly TaxCodeServiceInterface $service
    ) {
        parent::__construct($apiResponse);
    }

    public function index(Request $request)
    {
        $taxCodes = $this->service->paginate(
            (int) $request->input('per_page', 15),
            $request->input('search')
        );

        return $this->collection(
            TaxCodeResource::collection($taxCodes)
        );
    }

    public function store(StoreTaxCodeRequest $request)
    {
        $taxCode = $this->service->create($request->validated());

        return $this->created(new TaxCodeResource($taxCode));
    }

    public function show(int $tax_code)
    {
        $taxCode = $this->service->findById($tax_code);

        abort_if($taxCode === null, 404);

        return $this->success(new TaxCodeResource($taxCode));
    }

    public function update(
        UpdateTaxCodeRequest $request,
        int $tax_code
    ) {
        $taxCode = $this->service->findById($tax_code);

        abort_if($taxCode === null, 404);

        $taxCode = $this->service->update(
            $taxCode,
            $request->validated()
        );

        return $this->success(new TaxCodeResource($taxCode));
    }

    public function destroy(int $tax_code)
    {
        $taxCode = $this->service->findById($tax_code);

        abort_if($taxCode === null, 404);

        $this->service->delete($taxCode);

        return $this->noContent();
    }

    public function trashed(Request $request)
    {
        $taxCodes = $this->service->paginateTrashed(
            (int) $request->input('per_page', 15),
            $request->input('search')
        );

        return $this->collection(
            TaxCodeResource::collection($taxCodes)
        );
    }

    public function restore(int $tax_code)
    {
        $taxCode = $this->service->findTrashedById($tax_code);

        abort_if($taxCode === null, 404);

        $this->service->restore($taxCode);
        $taxCode->refresh();

        return $this->success(new TaxCodeResource($taxCode));
    }

    public function forceDestroy(int $tax_code)
    {
        $taxCode = $this->service->findTrashedById($tax_code);

        abort_if($taxCode === null, 404);

        $this->service->forceDelete($taxCode);

        return $this->noContent();
    }
}
