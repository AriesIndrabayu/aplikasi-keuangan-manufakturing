<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1\AccountPayable;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ApPaymentAllocationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ap_payment_id' => $this->ap_payment_id,
            'ap_bill_id' => $this->ap_bill_id,
            'allocated_amount' => $this->allocated_amount,
            'created_by' => $this->created_by,

            'payment' => $this->whenLoaded('payment', fn () => [
                'id' => $this->payment->id,
                'payment_number' => $this->payment->payment_number,
                'status' => $this->payment->status,
            ]),

            'bill' => $this->whenLoaded('bill', fn () => [
                'id' => $this->bill->id,
                'bill_number' => $this->bill->bill_number,
                'status' => $this->bill->status,
            ]),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
