<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1\AccountReceivable;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ArOutstandingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $today = Carbon::today();
        $dueDate = Carbon::parse($this->due_date)->startOfDay();

        $outstanding = (float) $this->outstanding_amount;

        if ($outstanding <= 0) {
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
            'invoice_id' => (int) $this->invoice_id,
            'customer_id' => (int) $this->customer_id,
            'invoice_number' => $this->invoice_number,
            'invoice_date' => $this->invoice_date,
            'due_date' => $this->due_date,

            'total_amount' => (string) $this->total_amount,
            'allocated_amount' => (string) $this->allocated_amount,
            'outstanding_amount' => (string) $this->outstanding_amount,

            'due_status' => $dueStatus,
            'days_overdue' => $daysOverdue,
        ];
    }
}
