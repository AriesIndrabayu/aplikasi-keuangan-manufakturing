<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1\Budget;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BudgetLineResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'budget_id' => $this->budget_id,

            'accounting_period_id' => $this->accounting_period_id,
            'accounting_period' => $this->whenLoaded(
                'accountingPeriod',
                fn () => [
                    'id' => $this->accountingPeriod->id,
                    'fiscal_year_id' => $this->accountingPeriod->fiscal_year_id,
                    'period_number' => $this->accountingPeriod->period_number,
                    'name' => $this->accountingPeriod->name,
                    'start_date' => $this->accountingPeriod->start_date,
                    'end_date' => $this->accountingPeriod->end_date,
                ],
            ),

            'account_id' => $this->account_id,
            'account' => $this->whenLoaded(
                'account',
                fn () => [
                    'id' => $this->account->id,
                    'code' => $this->account->code,
                    'name' => $this->account->name,
                    'account_type' => $this->account->account_type,
                    'is_active' => $this->account->is_active,
                ],
            ),

            'cost_center_id' => $this->cost_center_id,
            'cost_center' => $this->whenLoaded(
                'costCenter',
                fn () => $this->costCenter
                    ? [
                        'id' => $this->costCenter->id,
                        'code' => $this->costCenter->code,
                        'name' => $this->costCenter->name,
                    ]
                    : null,
            ),

            'department_id' => $this->department_id,
            'department' => $this->whenLoaded(
                'department',
                fn () => $this->department
                    ? [
                        'id' => $this->department->id,
                        'code' => $this->department->code,
                        'name' => $this->department->name,
                    ]
                    : null,
            ),

            'dimension_key' => $this->dimension_key,
            'amount' => $this->amount,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
