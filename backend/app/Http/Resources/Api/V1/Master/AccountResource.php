<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1\Master;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AccountResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'parent_id' => $this->parent_id,
            'code' => $this->code,
            'name' => $this->name,
            'account_type' => $this->account_type,
            'normal_balance' => $this->normal_balance,
            'report_mapping' => $this->report_mapping,
            'description' => $this->description,
            'is_active' => $this->is_active,
            'parent' => $this->whenLoaded('parent', function () {
                if ($this->parent === null) {
                    return null;
                }

                return [
                    'id' => $this->parent->id,
                    'code' => $this->parent->code,
                    'name' => $this->parent->name,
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
