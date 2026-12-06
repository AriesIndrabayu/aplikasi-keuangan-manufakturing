<?php

namespace App\Http\Controllers\Api\V1\AccountReceivable;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Resources\Api\V1\AccountReceivable\ArMonitoringResource;
use App\Models\Customer;
use App\Services\AccountReceivable\Contracts\ArMonitoringServiceInterface;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ArMonitoringController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        protected ArMonitoringServiceInterface $service
    ) {
        parent::__construct($apiResponse);
    }

    /**
     * GET /api/v1/ar-monitoring
     *
     * Monitoring seluruh customer.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'as_of_date' => [
                'nullable',
                'date_format:Y-m-d',
            ],
            'customer_id' => [
                'nullable',
                'integer',
            ],
            'search' => [
                'nullable',
                'string',
                'max:100',
            ],
            'monitoring_status' => [
                'nullable',
                'string',
                Rule::in([
                    'paid',
                    'not_due',
                    'due_today',
                    'overdue',
                ]),
            ],
            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],
        ]);

        $asOfDate = $validated['as_of_date']
            ?? now()->toDateString();

        $filters = [
            'customer_id' => $validated['customer_id'] ?? null,
            'search' => $validated['search'] ?? null,
            'monitoring_status' => $validated['monitoring_status'] ?? null,
        ];

        $perPage = $validated['per_page'] ?? 15;

        $paginator = $this->service->paginate(
            $asOfDate,
            $filters,
            $perPage
        );

        $summary = $this->service->getSummary(
            $asOfDate,
            $filters
        );

        return $this->collection(
            ArMonitoringResource::collection($paginator),
            [
                'as_of_date' => $asOfDate,
                'summary' => $summary,
            ]
        );
    }

    /**
     * GET /api/v1/customers/{customer}/monitoring
     *
     * Monitoring piutang berdasarkan customer.
     */
    public function customer(Request $request, int $customer)
    {
        Customer::query()->findOrFail($customer);

        $validated = $request->validate([
            'as_of_date' => [
                'nullable',
                'date_format:Y-m-d',
            ],
            'search' => [
                'nullable',
                'string',
                'max:100',
            ],
            'monitoring_status' => [
                'nullable',
                'string',
                Rule::in([
                    'paid',
                    'not_due',
                    'due_today',
                    'overdue',
                ]),
            ],
            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],
        ]);

        $asOfDate = $validated['as_of_date']
            ?? now()->toDateString();

        $filters = [
            'customer_id' => $customer,
            'search' => $validated['search'] ?? null,
            'monitoring_status' => $validated['monitoring_status'] ?? null,
        ];

        $perPage = $validated['per_page'] ?? 15;

        $paginator = $this->service->paginate(
            $asOfDate,
            $filters,
            $perPage
        );

        $summary = $this->service->getSummary(
            $asOfDate,
            $filters
        );

        return $this->collection(
            ArMonitoringResource::collection($paginator),
            [
                'customer_id' => $customer,
                'as_of_date' => $asOfDate,
                'summary' => $summary,
            ]
        );
    }
}
