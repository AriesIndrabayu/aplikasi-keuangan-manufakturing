<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1\Master;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VendorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'vendor_type' => $this->vendor_type,
            'tax_code_id' => $this->tax_code_id,
            'tax_number' => $this->tax_number,
            'address' => $this->address,
            'phone' => $this->phone,
            'email' => $this->email,
            'is_active' => $this->is_active,

            'tax_code' => $this->whenLoaded('taxCode', function () {
                if ($this->taxCode === null) {
                    return null;
                }

                return [
                    'id' => $this->taxCode->id,
                    'code' => $this->taxCode->code,
                    'name' => $this->taxCode->name,
                    'tax_type' => $this->taxCode->tax_type,
                    'rate' => $this->taxCode->rate,
                ];
            }),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            'deleted_at' => $this->when(
                $this->resource->trashed(),
                $this->deleted_at
            ),
        ];
    }
}
