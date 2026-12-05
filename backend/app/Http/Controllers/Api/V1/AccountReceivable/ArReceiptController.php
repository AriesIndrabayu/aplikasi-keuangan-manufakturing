<?php

namespace App\Http\Controllers\Api\V1\AccountReceivable;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\AccountReceivable\Receipt\StoreArReceiptRequest;
use App\Http\Requests\Api\V1\AccountReceivable\Receipt\UpdateArReceiptRequest;
use App\Http\Resources\Api\V1\AccountReceivable\ArReceiptResource;
use App\Services\AccountReceivable\Contracts\ArReceiptServiceInterface;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;

class ArReceiptController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        private readonly ArReceiptServiceInterface $service,
    ) {
        parent::__construct($apiResponse);
    }

    public function index(Request $request)
    {
        $receipts = $this->service->paginate(
            (int) $request->input('per_page', 15),
            $request->only([
                'search',
                'customer_id',
                'status',
                'date_from',
                'date_to',
            ])
        );

        return $this->collection(
            ArReceiptResource::collection($receipts)
        );
    }

    public function store(StoreArReceiptRequest $request)
    {
        $receipt = $this->service->create($request->validated());
        $receipt->load(['creator', 'poster']);

        return $this->created(new ArReceiptResource($receipt));
    }

    public function show(int $receipt)
    {
        $item = $this->service->findById($receipt);

        abort_if($item === null, 404);

        return $this->success(new ArReceiptResource($item));
    }

    public function update(
        UpdateArReceiptRequest $request,
        int $receipt
    ) {
        $item = $this->service->findById($receipt);

        abort_if($item === null, 404);

        $item = $this->service->update($item, $request->validated());
        $item->load(['creator', 'poster']);

        return $this->success(new ArReceiptResource($item));
    }

    public function destroy(int $receipt)
    {
        $item = $this->service->findById($receipt);

        abort_if($item === null, 404);

        $this->service->delete($item);

        return $this->noContent();
    }

    public function post(
        Request $request,
        int $receipt
    ) {
        $item = $this->service->post(
            $receipt,
            (int) $request->user()->getAuthIdentifier()
        );

        $item->load(['creator', 'poster']);

        return $this->success(new ArReceiptResource($item));
    }
}
