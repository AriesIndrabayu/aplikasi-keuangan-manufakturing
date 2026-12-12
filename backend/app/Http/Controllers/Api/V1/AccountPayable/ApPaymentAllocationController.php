<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\AccountPayable;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\AccountPayable\PaymentAllocation\StoreApPaymentAllocationRequest;
use App\Http\Requests\Api\V1\AccountPayable\PaymentAllocation\UpdateApPaymentAllocationRequest;
use App\Http\Resources\Api\V1\AccountPayable\ApPaymentAllocationResource;
use App\Models\AccountPayable\ApPaymentAllocation;
use App\Services\AccountPayable\ApPaymentAllocationService;
use App\Support\Api\ApiResponse;

class ApPaymentAllocationController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        private readonly ApPaymentAllocationService $service,
    ) {
        parent::__construct($apiResponse);
    }

    public function store(
        StoreApPaymentAllocationRequest $request,
        int $payment,
    ) {
        $data = $request->validated();

        $allocation = $this->service->create(
            $payment,
            (int) $data['bill_id'],
            (string) $data['allocated_amount'],
            (int) $request->user()->getAuthIdentifier(),
        );

        $allocation->load(['payment', 'bill']);

        return $this->created(
            new ApPaymentAllocationResource($allocation)
        );
    }

    public function update(
        UpdateApPaymentAllocationRequest $request,
        int $payment,
        int $allocation,
    ) {
        $this->ensureAllocationBelongsToPayment(
            $payment,
            $allocation,
        );

        $item = $this->service->update(
            $allocation,
            (string) $request->validated('allocated_amount'),
            (int) $request->user()->getAuthIdentifier(),
        );

        $item->load(['payment', 'bill']);

        return $this->success(
            new ApPaymentAllocationResource($item)
        );
    }

    public function destroy(
        int $payment,
        int $allocation,
    ) {
        $this->ensureAllocationBelongsToPayment(
            $payment,
            $allocation,
        );

        $this->service->delete(
            $allocation,
            (int) request()->user()->getAuthIdentifier(),
        );

        return $this->noContent();
    }

    private function ensureAllocationBelongsToPayment(
        int $paymentId,
        int $allocationId,
    ): void {
        $item = ApPaymentAllocation::query()->findOrFail($allocationId);

        abort_unless(
            (int) $item->ap_payment_id === $paymentId,
            404,
        );
    }
}
