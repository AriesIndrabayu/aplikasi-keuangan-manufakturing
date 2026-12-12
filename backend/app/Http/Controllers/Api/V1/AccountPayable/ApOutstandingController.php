<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\AccountPayable;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Resources\Api\V1\AccountPayable\ApOutstandingResource;
use App\Services\AccountPayable\Contracts\ApOutstandingServiceInterface;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;

class ApOutstandingController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        protected ApOutstandingServiceInterface $service
    ) {
        parent::__construct($apiResponse);
    }

    /**
     * GET /api/v1/ap-outstanding
     *
     * Menampilkan Outstanding seluruh vendor
     * atau vendor tertentu melalui filter.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'vendor_id' => ['nullable', 'integer'],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ], [
            'per_page.max' => 'Jumlah data per halaman maksimal 100.',
        ]);

        $filters = [
            'vendor_id' => $validated['vendor_id'] ?? null,
            'search' => $validated['search'] ?? null,
        ];

        $perPage = (int) ($validated['per_page'] ?? 15);

        $paginator = $this->service->paginate(
            $perPage,
            $filters
        );

        $summary = $this->service->getSummary($filters);

        return $this->collection(
            ApOutstandingResource::collection($paginator),
            [
                'summary' => $summary,
            ]
        );
    }
}
