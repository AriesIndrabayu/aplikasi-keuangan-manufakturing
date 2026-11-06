<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1\Master;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AccountingPeriodResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'fiscal_year_id' => $this->fiscal_year_id,
            'fiscal_year' => $this->whenLoaded('fiscalYear', fn () => [
                'id' => $this->fiscalYear->id,
                'code' => $this->fiscalYear->code,
                'name' => $this->fiscalYear->name,
                'start_date' => $this->fiscalYear->start_date?->toDateString(),
                'end_date' => $this->fiscalYear->end_date?->toDateString(),
            ]),
            'period_number' => $this->period_number,
            'name' => $this->name,
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'status' => $this->status,
            'closed_at' => $this->closed_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'deleted_at' => $this->when($this->resource->trashed(), $this->deleted_at),
        ];
    }
}
