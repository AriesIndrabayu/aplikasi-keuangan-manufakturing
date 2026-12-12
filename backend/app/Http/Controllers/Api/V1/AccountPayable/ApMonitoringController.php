<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\AccountPayable;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Resources\Api\V1\AccountPayable\ApMonitoringResource;
use App\Services\AccountPayable\Contracts\ApMonitoringServiceInterface;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ApMonitoringController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        protected ApMonitoringServiceInterface $service
    ) {
        parent::__construct($apiResponse);
    }

    /**
     * GET /api/v1/ap-monitoring
     *
     * Menampilkan monitoring seluruh AP Bill
     * atau vendor tertentu melalui filter.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'as_of_date' => ['nullable', 'date_format:Y-m-d'],
            'vendor_id' => ['nullable', 'integer'],
            'search' => ['nullable', 'string', 'max:100'],
            'monitoring_status' => [
                'nullable',
                'in:paid,not_due,due_today,overdue',
            ],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ], [
            'as_of_date.date_format' => 'Tanggal acuan harus menggunakan format YYYY-MM-DD.',
            'monitoring_status.in' => 'Status monitoring tidak valid.',
            'per_page.max' => 'Jumlah data per halaman maksimal 100.',
        ]);

        $asOfDate = $validated['as_of_date']
            ?? Carbon::today()->toDateString();

        $filters = [
            'vendor_id' => $validated['vendor_id'] ?? null,
            'search' => $validated['search'] ?? null,
            'monitoring_status' => $validated['monitoring_status'] ?? null,
        ];

        $perPage = (int) ($validated['per_page'] ?? 15);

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
            ApMonitoringResource::collection($paginator),
            [
                'as_of_date' => $asOfDate,
                'summary' => $summary,
            ]
        );
    }
}
