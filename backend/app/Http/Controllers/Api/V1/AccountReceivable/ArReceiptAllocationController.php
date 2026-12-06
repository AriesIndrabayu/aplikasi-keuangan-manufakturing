<?php

namespace App\Http\Controllers\Api\V1\AccountReceivable;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\AccountReceivable\ReceiptAllocation\StoreArReceiptAllocationRequest;
use App\Http\Requests\Api\V1\AccountReceivable\ReceiptAllocation\UpdateArReceiptAllocationRequest;
use App\Http\Resources\Api\V1\AccountReceivable\ArReceiptAllocationResource;
use App\Models\AccountReceivable\ArReceiptAllocation;
use App\Services\AccountReceivable\ArReceiptAllocationService;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;

class ArReceiptAllocationController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        private readonly ArReceiptAllocationService $service,
    ) {
        parent::__construct($apiResponse);
    }

    public function store(
        StoreArReceiptAllocationRequest $request,
        int $receipt,
    ) {
        $data = $request->validated();

        $allocation = $this->service->create(
            $receipt,
            (int) $data['invoice_id'],
            (string) $data['allocated_amount'],
            (int) $request->user()->getAuthIdentifier(),
        );

        $allocation->load(['receipt', 'invoice']);

        return $this->created(
            new ArReceiptAllocationResource($allocation)
        );
    }

    public function update(
        UpdateArReceiptAllocationRequest $request,
        int $receipt,
        int $allocation,
    ) {
        $this->ensureAllocationBelongsToReceipt($receipt, $allocation);

        $item = $this->service->update(
            $allocation,
            (string) $request->validated('allocated_amount'),
            (int) $request->user()->getAuthIdentifier(),
        );

        $item->load(['receipt', 'invoice']);

        return $this->success(
            new ArReceiptAllocationResource($item)
        );
    }

    public function destroy(
        int $receipt,
        int $allocation,
    ) {
        $this->ensureAllocationBelongsToReceipt($receipt, $allocation);

        $this->service->delete(
            $allocation,
            (int) request()->user()->getAuthIdentifier(),
        );

        return $this->noContent();
    }

    private function ensureAllocationBelongsToReceipt(
        int $receiptId,
        int $allocationId,
    ): void {
        $item = ArReceiptAllocation::query()->findOrFail($allocationId);

        abort_unless(
            (int) $item->ar_receipt_id === $receiptId,
            404,
        );
    }
}
