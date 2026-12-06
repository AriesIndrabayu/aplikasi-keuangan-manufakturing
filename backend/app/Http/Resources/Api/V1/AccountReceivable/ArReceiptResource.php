<?php

namespace App\Http\Resources\Api\V1\AccountReceivable;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ArReceiptResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'receipt_number' => $this->receipt_number,
            'customer_id' => $this->customer_id,
            'receipt_date' => $this->receipt_date?->toDateString(),
            'amount' => $this->amount,
            'cash_bank_account_id' => $this->cash_bank_account_id,
            'payment_method' => $this->payment_method,
            'reference_number' => $this->reference_number,
            'notes' => $this->notes,
            'status' => $this->status,

            'created_by' => $this->created_by,
            'posted_by' => $this->posted_by,

            'posted_at' => $this->posted_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),

            'customer' => $this->whenLoaded('customer'),
            'cash_bank_account' => $this->whenLoaded('cashBankAccount'),

            'creator' => $this->whenLoaded('creator', fn () => $this->creator
                ? [
                    'id' => $this->creator->id,
                    'name' => $this->creator->name,
                    'nip' => $this->creator->nip,
                ]
                : null
            ),

            'poster' => $this->whenLoaded('poster', fn () => $this->poster
                ? [
                    'id' => $this->poster->id,
                    'name' => $this->poster->name,
                    'nip' => $this->poster->nip,
                ]
                : null
            ),

            'allocations' => $this->whenLoaded(
                'allocations',
                fn () => ArReceiptAllocationResource::collection(
                    $this->allocations
                )
            ),
        ];
    }
}
