<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\CashManagement;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\CashManagement\UpdateDocumentSequenceRequest;
use App\Http\Resources\Api\V1\CashManagement\DocumentSequenceResource;
use App\Services\CashManagement\Contracts\DocumentSequenceServiceInterface;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;

class DocumentSequenceController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        private readonly DocumentSequenceServiceInterface $service
    ) {
        parent::__construct($apiResponse);
    }

    public function index(Request $request)
    {
        $sequences = $this->service->paginate(
            (int) $request->input('per_page', 15),
            $request->input('search'),
            $request->filled('year') ? (int) $request->input('year') : null
        );

        return $this->collection(
            DocumentSequenceResource::collection($sequences)
        );
    }

    public function show(int $document_sequence)
    {
        $sequence = $this->service->findById($document_sequence);

        abort_if(! $sequence, 404);

        return $this->success(new DocumentSequenceResource($sequence));
    }

    public function update(
        UpdateDocumentSequenceRequest $request,
        int $document_sequence
    ) {
        $sequence = $this->service->findById($document_sequence);

        abort_if(! $sequence, 404);

        $sequence = $this->service->advanceLastNumber(
            $sequence,
            (int) $request->validated('last_number')
        );

        return $this->success(new DocumentSequenceResource($sequence));
    }
}
