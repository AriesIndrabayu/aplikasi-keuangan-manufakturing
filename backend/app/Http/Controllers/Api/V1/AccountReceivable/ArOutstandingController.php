<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\AccountReceivable;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Resources\Api\V1\AccountReceivable\ArOutstandingResource;
use App\Models\Customer;
use App\Services\AccountReceivable\Contracts\ArOutstandingServiceInterface;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ArOutstandingController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        private readonly ArOutstandingServiceInterface $service,
    ) {
        parent::__construct($apiResponse);
    }

    /**
     * GET /ar-outstanding
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $filters = [
            'customer_id' => $validated['customer_id'] ?? null,
            'search' => $validated['search'] ?? null,
        ];

        $items = $this->service->paginate(
            (int) ($validated['per_page'] ?? 15),
            $filters
        );

        $summary = $this->service->getSummary(
            isset($filters['customer_id'])
                ? (int) $filters['customer_id']
                : null
        );

        return $this->collection(
            ArOutstandingResource::collection($items),
            [
                'summary' => $summary,
            ]
        );
    }

    /**
     * GET /ar-invoices/{invoice}/outstanding
     */
    public function invoice(int $invoice): JsonResponse
    {
        $item = $this->service->findInvoiceOutstanding($invoice);

        if ($item === null) {
            abort(404);
        }

        return $this->success(
            new ArOutstandingResource($item)
        );
    }

    /**
     * GET /customers/{customer}/outstanding
     */
    public function customer(
        Request $request,
        int $customer
    ): JsonResponse {
        Customer::query()->findOrFail($customer);

        $validated = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $items = $this->service->getCustomerOutstanding(
            $customer,
            (int) ($validated['per_page'] ?? 15)
        );

        $summary = $this->service->getSummary($customer);

        return $this->collection(
            ArOutstandingResource::collection($items),
            [
                'customer_id' => $customer,
                'summary' => $summary,
            ]
        );
    }
}
