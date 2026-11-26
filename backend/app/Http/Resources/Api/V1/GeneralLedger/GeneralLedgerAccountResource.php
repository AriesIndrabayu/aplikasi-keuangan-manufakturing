<?php

namespace App\Http\Resources\Api\V1\GeneralLedger;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GeneralLedgerAccountResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'account_type' => $this->account_type,
            'normal_balance' => $this->normal_balance,
            'description' => $this->description,
            'is_active' => $this->is_active,
        ];
    }
}
