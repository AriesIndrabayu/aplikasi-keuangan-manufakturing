<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1\AccountPayable;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ApBillDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ap_bill_id' => $this->ap_bill_id,
            'account_id' => $this->account_id,
            'account' => $this->whenLoaded('account', function () {
                return [
                    'id' => $this->account->id,
                    'code' => $this->account->code,
                    'name' => $this->account->name,
                ];
            }),
            'line_number' => $this->line_number,
            'description' => $this->description,
            'quantity' => $this->quantity,
            'unit' => $this->unit,
            'unit_price' => $this->unit_price,
            'discount_amount' => $this->discount_amount,
            'tax_amount' => $this->tax_amount,
            'line_total' => $this->line_total,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
