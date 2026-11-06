<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1\Master;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CashBankAccountResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'account_id' => $this->account_id,
            'code' => $this->code,
            'name' => $this->name,
            'account_category' => $this->account_category,
            'bank_name' => $this->bank_name,
            'account_number' => $this->account_number,
            'account_holder' => $this->account_holder,
            'description' => $this->description,
            'is_active' => $this->is_active,

            'account' => $this->whenLoaded('account', function () {
                if ($this->account === null) {
                    return null;
                }

                return [
                    'id' => $this->account->id,
                    'code' => $this->account->code,
                    'name' => $this->account->name,
                    'account_type' => $this->account->account_type,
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
