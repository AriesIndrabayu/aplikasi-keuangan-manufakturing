<?php

namespace App\Http\Resources\Api\V1\GeneralLedger;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TrialBalanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'period' => [
                'date_from' => $this->resource['period']['date_from'],
                'date_to' => $this->resource['period']['date_to'],
            ],

            'accounts' => $this->resource['accounts'],
        ];
    }
}
