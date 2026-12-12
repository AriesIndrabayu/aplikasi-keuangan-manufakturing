<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1\AccountPayable;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ApOutstandingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $today = Carbon::today();
        $dueDate = Carbon::parse($this->due_date)->startOfDay();

        $outstanding = (string) $this->outstanding_amount;

        if (bccomp($outstanding, '0', 2) <= 0) {
            $dueStatus = 'paid';
            $daysOverdue = 0;
        } elseif ($dueDate->gt($today)) {
            $dueStatus = 'not_due';
            $daysOverdue = 0;
        } elseif ($dueDate->equalTo($today)) {
            $dueStatus = 'due_today';
            $daysOverdue = 0;
        } else {
            $dueStatus = 'overdue';
            $daysOverdue = (int) $dueDate->diffInDays($today);
        }

        return [
            'bill_id' => (int) $this->bill_id,
            'vendor_id' => (int) $this->vendor_id,
            'bill_number' => $this->bill_number,
            'bill_date' => $this->bill_date,
            'due_date' => $this->due_date,

            'total_amount' => (string) $this->total_amount,
            'allocated_amount' => (string) $this->allocated_amount,
            'outstanding_amount' => (string) $this->outstanding_amount,

            'due_status' => $dueStatus,
            'days_overdue' => $daysOverdue,
        ];
    }
}
