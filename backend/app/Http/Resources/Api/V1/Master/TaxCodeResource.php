<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1\Master;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaxCodeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'tax_type' => $this->tax_type,
            'rate' => $this->rate,
            'description' => $this->description,
            'is_active' => $this->is_active,

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            'deleted_at' => $this->when(
                $this->resource->trashed(),
                $this->deleted_at
            ),
        ];
    }
}
