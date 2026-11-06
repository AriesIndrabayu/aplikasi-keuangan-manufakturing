<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Master;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\Master\Vendor\StoreVendorRequest;
use App\Http\Requests\Api\V1\Master\Vendor\UpdateVendorRequest;
use App\Http\Resources\Api\V1\Master\VendorResource;
use App\Services\Master\Contracts\VendorServiceInterface;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;

class VendorController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        private readonly VendorServiceInterface $service
    ) {
        parent::__construct($apiResponse);
    }

    public function index(Request $request)
    {
        $vendors = $this->service->paginate(
            (int) $request->input('per_page', 15),
            $request->input('search')
        );

        return $this->collection(VendorResource::collection($vendors));
    }

    public function store(StoreVendorRequest $request)
    {
        $vendor = $this->service->create($request->validated());

        return $this->created(new VendorResource($vendor));
    }

    public function show(int $vendor)
    {
        $vendorModel = $this->service->findById($vendor);

        abort_if($vendorModel === null, 404);

        return $this->success(new VendorResource($vendorModel));
    }

    public function update(UpdateVendorRequest $request, int $vendor)
    {
        $vendorModel = $this->service->findById($vendor);

        abort_if($vendorModel === null, 404);

        $vendorModel = $this->service->update(
            $vendorModel,
            $request->validated()
        );

        return $this->success(new VendorResource($vendorModel));
    }

    public function destroy(int $vendor)
    {
        $vendorModel = $this->service->findById($vendor);

        abort_if($vendorModel === null, 404);

        $this->service->delete($vendorModel);

        return $this->noContent();
    }

    public function trashed(Request $request)
    {
        $vendors = $this->service->paginateTrashed(
            (int) $request->input('per_page', 15),
            $request->input('search')
        );

        return $this->collection(VendorResource::collection($vendors));
    }

    public function restore(int $vendor)
    {
        $vendorModel = $this->service->findTrashedById($vendor);

        abort_if($vendorModel === null, 404);

        $this->service->restore($vendorModel);
        $vendorModel->refresh()->load('taxCode');

        return $this->success(new VendorResource($vendorModel));
    }

    public function forceDestroy(int $vendor)
    {
        $vendorModel = $this->service->findTrashedById($vendor);

        abort_if($vendorModel === null, 404);

        $this->service->forceDelete($vendorModel);

        return $this->noContent();
    }
}
