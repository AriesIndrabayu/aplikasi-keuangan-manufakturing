<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\AccountPayable;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\AccountPayable\Bill\StoreApBillRequest;
use App\Http\Requests\Api\V1\AccountPayable\Bill\UpdateApBillRequest;
use App\Http\Resources\Api\V1\AccountPayable\ApBillResource;
use App\Services\AccountPayable\Contracts\ApBillServiceInterface;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;

class ApBillController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        private readonly ApBillServiceInterface $service,
    ) {
        parent::__construct($apiResponse);
    }

    public function index(Request $request)
    {
        $bills = $this->service->paginate([
            'per_page' => (int) $request->input('per_page', 15),
            'search' => $request->input('search'),
            'status' => $request->input('status'),
            'vendor_id' => $request->input('vendor_id'),
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
        ]);

        return $this->collection(ApBillResource::collection($bills));
    }

    public function store(StoreApBillRequest $request)
    {
        $bill = $this->service->create(
            $request->validated(),
            (int) $request->user()->id
        );

        return $this->created(new ApBillResource($bill));
    }

    public function show(int $bill)
    {
        return $this->success(
            new ApBillResource($this->service->findById($bill))
        );
    }

    public function update(UpdateApBillRequest $request, int $bill)
    {
        $updated = $this->service->update($bill, $request->validated());

        return $this->success(new ApBillResource($updated));
    }

    public function destroy(int $bill)
    {
        $this->service->delete($bill);

        return $this->noContent();
    }

    public function post(Request $request, int $bill)
    {
        $posted = $this->service->post($bill, (int) $request->user()->id);

        return $this->success(new ApBillResource($posted));
    }
}
