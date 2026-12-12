<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\AccountPayable;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\AccountPayable\Payment\StoreApPaymentRequest;
use App\Http\Requests\Api\V1\AccountPayable\Payment\UpdateApPaymentRequest;
use App\Http\Resources\Api\V1\AccountPayable\ApPaymentResource;
use App\Services\AccountPayable\Contracts\ApPaymentServiceInterface;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;

class ApPaymentController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        private readonly ApPaymentServiceInterface $service,
    ) {
        parent::__construct($apiResponse);
    }

    public function index(Request $request)
    {
        $payments = $this->service->paginate(
            (int) $request->input('per_page', 15),
            $request->only([
                'search',
                'vendor_id',
                'status',
                'date_from',
                'date_to',
            ])
        );

        return $this->collection(
            ApPaymentResource::collection($payments)
        );
    }

    public function store(StoreApPaymentRequest $request)
    {
        $payment = $this->service->create($request->validated());
        $payment->load(['vendor', 'cashBankAccount', 'creator', 'poster']);

        return $this->created(new ApPaymentResource($payment));
    }

    public function show(int $payment)
    {
        $item = $this->service->findById($payment);

        abort_if($item === null, 404);

        return $this->success(new ApPaymentResource($item));
    }

    public function update(
        UpdateApPaymentRequest $request,
        int $payment
    ) {
        $item = $this->service->findById($payment);

        abort_if($item === null, 404);

        $item = $this->service->update($item, $request->validated());
        $item->load(['vendor', 'cashBankAccount', 'creator', 'poster']);

        return $this->success(new ApPaymentResource($item));
    }

    public function destroy(int $payment)
    {
        $item = $this->service->findById($payment);

        abort_if($item === null, 404);

        $this->service->delete($item);

        return $this->noContent();
    }

    public function post(
        Request $request,
        int $payment
    ) {
        $item = $this->service->post(
            $payment,
            (int) $request->user()->getAuthIdentifier()
        );

        $item->load(['vendor', 'cashBankAccount', 'creator', 'poster']);

        return $this->success(new ApPaymentResource($item));
    }
}
