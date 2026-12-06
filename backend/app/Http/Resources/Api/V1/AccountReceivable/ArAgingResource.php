<?php

namespace App\Http\Resources\Api\V1\AccountReceivable;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ArAgingResource extends JsonResource
{
    /**
     * Transform resource menjadi array.
     */
    public function toArray(Request $request): array
    {
        return [
            'invoice_id' => (int) $this->invoice_id,
            'customer_id' => (int) $this->customer_id,

            'invoice_number' => $this->invoice_number,

            'invoice_date' => $this->invoice_date,
            'due_date' => $this->due_date,

            'total_amount' => (string) $this->total_amount,
            'allocated_amount' => (string) $this->allocated_amount,
            'outstanding_amount' => (string) $this->outstanding_amount,

            'days_overdue' => (int) $this->days_overdue,
            'aging_bucket' => $this->aging_bucket,
        ];
    }
}
