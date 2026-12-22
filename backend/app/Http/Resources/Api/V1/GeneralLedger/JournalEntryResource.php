<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1\GeneralLedger;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JournalEntryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'journal_number' => $this->journal_number,

            'journal_date' => $this->journal_date?->format('Y-m-d'),

            'accounting_period_id' => $this->accounting_period_id,

            'source_type' => $this->source_type,

            'source_id' => $this->source_id,

            'description' => $this->description,

            'status' => $this->status,

            'draft_version' => $this->draft_version,
            'can_modify_draft' => $this->resource->isManualDraft()
                && $this->resource->relationLoaded('accountingPeriod')
                && $this->accountingPeriod?->status === 'open',

            'reversal_of_id' => $this->reversal_of_id,

            'posted_at' => $this->posted_at?->toIso8601String(),

            'posted_by' => $this->posted_by,

            'accounting_period' => $this->whenLoaded(
                'accountingPeriod',
                function () {
                    if ($this->accountingPeriod === null) {
                        return null;
                    }

                    return [
                        'id' => $this->accountingPeriod->id,
                        'name' => $this->accountingPeriod->name,
                        'start_date' => $this->accountingPeriod->start_date
                            ?->format('Y-m-d'),
                        'end_date' => $this->accountingPeriod->end_date
                            ?->format('Y-m-d'),
                        'status' => $this->accountingPeriod->status,
                    ];
                }
            ),

            'lines' => JournalLineResource::collection(
                $this->whenLoaded('lines')
            ),

            'reversal' => $this->whenLoaded(
                'reversal',
                function () {
                    if ($this->reversal === null) {
                        return null;
                    }

                    return [
                        'id' => $this->reversal->id,
                        'journal_number' => $this->reversal->journal_number,
                        'journal_date' => $this->reversal->journal_date
                            ?->format('Y-m-d'),
                        'status' => $this->reversal->status,
                    ];
                }
            ),

            'posted_by_user' => $this->whenLoaded(
                'postedBy',
                function () {
                    if ($this->postedBy === null) {
                        return null;
                    }

                    return [
                        'id' => $this->postedBy->id,
                        'name' => $this->postedBy->name,
                    ];
                }
            ),

            'created_at' => $this->created_at?->toIso8601String(),

            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
