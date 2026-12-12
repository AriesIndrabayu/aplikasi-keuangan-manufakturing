<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\AccountPayable;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Resources\Api\V1\AccountPayable\ApAgingResource;
use App\Models\Vendor;
use App\Services\AccountPayable\Contracts\ApAgingServiceInterface;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;

class ApAgingController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        protected ApAgingServiceInterface $service
    ) {
        parent::__construct($apiResponse);
    }

    /**
     * GET /api/v1/ap-aging
     *
     * Menampilkan Aging seluruh vendor
     * atau vendor tertentu melalui filter.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'as_of_date' => [
                'nullable',
                'date_format:Y-m-d',
            ],
            'vendor_id' => [
                'nullable',
                'integer',
            ],
            'search' => [
                'nullable',
                'string',
                'max:100',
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
            'vendor_id' => $validated['vendor_id'] ?? null,
            'search' => $validated['search'] ?? null,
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
            ApAgingResource::collection($paginator),
            [
                'as_of_date' => $asOfDate,
                'summary' => $summary,
            ]
        );
    }

    /**
     * GET /api/v1/vendors/{vendor}/aging
     *
     * Menampilkan Aging berdasarkan vendor.
     */
    public function vendor(Request $request, int $vendor)
    {
        Vendor::query()->findOrFail($vendor);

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
            'vendor_id' => $vendor,
            'search' => $validated['search'] ?? null,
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
            ApAgingResource::collection($paginator),
            [
                'vendor_id' => $vendor,
                'as_of_date' => $asOfDate,
                'summary' => $summary,
            ]
        );
    }
}
