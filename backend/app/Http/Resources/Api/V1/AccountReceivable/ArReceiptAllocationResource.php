<?php

namespace App\Http\Resources\Api\V1\AccountReceivable;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ArReceiptAllocationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ar_receipt_id' => $this->ar_receipt_id,
            'ar_invoice_id' => $this->ar_invoice_id,
            'allocated_amount' => $this->allocated_amount,
            'created_by' => $this->created_by,

            'receipt' => $this->whenLoaded('receipt', fn () => [
                'id' => $this->receipt->id,
                'receipt_number' => $this->receipt->receipt_number,
                'status' => $this->receipt->status,
            ]),

            'invoice' => $this->whenLoaded('invoice', fn () => [
                'id' => $this->invoice->id,
                'invoice_number' => $this->invoice->invoice_number,
                'status' => $this->invoice->status,
            ]),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
