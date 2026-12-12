<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1\AccountPayable;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ApMonitoringResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'bill_id' => (int) $this->bill_id,
            'vendor_id' => (int) $this->vendor_id,

            'bill_number' => $this->bill_number,

            'bill_date' => $this->bill_date,
            'due_date' => $this->due_date,

            'total_amount' => (string) $this->total_amount,
            'allocated_amount' => (string) $this->allocated_amount,
            'outstanding_amount' => (string) $this->outstanding_amount,

            'days_overdue' => (int) $this->days_overdue,

            'monitoring_status' => $this->monitoring_status,
        ];
    }
}
