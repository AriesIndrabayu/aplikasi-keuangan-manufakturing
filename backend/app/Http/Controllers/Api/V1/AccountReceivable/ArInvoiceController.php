<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\AccountReceivable;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\AccountReceivable\Invoice\StoreArInvoiceRequest;
use App\Http\Requests\Api\V1\AccountReceivable\Invoice\UpdateArInvoiceRequest;
use App\Http\Resources\Api\V1\AccountReceivable\ArInvoiceResource;
use App\Services\AccountReceivable\Contracts\ArInvoiceServiceInterface;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;

class ArInvoiceController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        private readonly ArInvoiceServiceInterface $service,
    ) {
        parent::__construct($apiResponse);
    }

    public function index(Request $request)
    {
        $invoices = $this->service->paginate([
            'per_page' => (int) $request->input('per_page', 15),
            'search' => $request->input('search'),
            'status' => $request->input('status'),
            'customer_id' => $request->input('customer_id'),
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
        ]);

        return $this->collection(ArInvoiceResource::collection($invoices));
    }

    public function store(StoreArInvoiceRequest $request)
    {
        $invoice = $this->service->create(
            $request->validated(),
            (int) $request->user()->id
        );

        return $this->created(new ArInvoiceResource($invoice));
    }

    public function show(int $invoice)
    {
        return $this->success(
            new ArInvoiceResource($this->service->findById($invoice))
        );
    }

    public function update(UpdateArInvoiceRequest $request, int $invoice)
    {
        $updated = $this->service->update($invoice, $request->validated());

        return $this->success(new ArInvoiceResource($updated));
    }

    public function destroy(int $invoice)
    {
        $this->service->delete($invoice);

        return $this->noContent();
    }

    public function post(Request $request, int $invoice)
    {
        $posted = $this->service->post($invoice, (int) $request->user()->id);

        return $this->success(new ArInvoiceResource($posted));
    }
}
