<?php

namespace App\Http\Resources\Api\V1\GeneralLedger;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GeneralLedgerSummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'account' => [
                'id' => $this->resource['account']->id,
                'code' => $this->resource['account']->code,
                'name' => $this->resource['account']->name,
                'account_type' => $this->resource['account']->account_type,
                'normal_balance' => $this->resource['account']->normal_balance,
            ],

            'period' => [
                'date_from' => $this->resource['period']['date_from'],
                'date_to' => $this->resource['period']['date_to'],
            ],

            'opening_balance' => $this->resource['opening_balance'],
            'total_debit' => $this->resource['total_debit'],
            'total_credit' => $this->resource['total_credit'],
            'ending_balance' => $this->resource['ending_balance'],
        ];
    }
}
