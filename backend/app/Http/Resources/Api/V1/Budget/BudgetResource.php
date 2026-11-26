<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1\Budget;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BudgetResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'fiscal_year_id' => $this->fiscal_year_id,

            'fiscal_year' => $this->whenLoaded(
                'fiscalYear',
                fn () => [
                    'id' => $this->fiscalYear->id,
                    'code' => $this->fiscalYear->code,
                    'name' => $this->fiscalYear->name,
                    'start_date' => $this->fiscalYear->start_date,
                    'end_date' => $this->fiscalYear->end_date,
                ],
            ),
            'total_amount' => $this->total_amount ?? '0.00',

            'code' => $this->code,
            'name' => $this->name,
            'status' => $this->status,
            'notes' => $this->notes,
            'created_by' => $this->created_by,
            'activated_at' => $this->activated_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
