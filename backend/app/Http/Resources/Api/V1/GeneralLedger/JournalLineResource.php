<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1\GeneralLedger;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JournalLineResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'journal_entry_id' => $this->journal_entry_id,

            'account_id' => $this->account_id,

            'cost_center_id' => $this->cost_center_id,

            'department_id' => $this->department_id,

            'description' => $this->description,

            'debit' => $this->debit,

            'credit' => $this->credit,

            'account' => $this->whenLoaded(
                'account',
                function () {
                    if ($this->account === null) {
                        return null;
                    }

                    return [
                        'id' => $this->account->id,
                        'code' => $this->account->code,
                        'name' => $this->account->name,
                    ];
                }
            ),

            'cost_center' => $this->whenLoaded(
                'costCenter',
                function () {
                    if ($this->costCenter === null) {
                        return null;
                    }

                    return [
                        'id' => $this->costCenter->id,
                        'code' => $this->costCenter->code,
                        'name' => $this->costCenter->name,
                    ];
                }
            ),

            'department' => $this->whenLoaded(
                'department',
                function () {
                    if ($this->department === null) {
                        return null;
                    }

                    return [
                        'id' => $this->department->id,
                        'code' => $this->department->code,
                        'name' => $this->department->name,
                    ];
                }
            ),
        ];
    }
}
