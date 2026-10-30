<?php

namespace App\Http\Resources\Api\V1\Foundation;

use App\Http\Resources\Api\V1\BaseApiResource;
use Illuminate\Http\Request;

class FoundationTestResource extends BaseApiResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'message' => $this->resource['message'] ?? null,
            'processed' => $this->resource['processed'] ?? false,
        ];
    }
}
