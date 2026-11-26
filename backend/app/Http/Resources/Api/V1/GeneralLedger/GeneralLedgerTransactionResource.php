<?php

namespace App\Http\Resources\Api\V1\GeneralLedger;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GeneralLedgerTransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $journal = $this->journalEntry;

        return [
            'id' => $this->id,

            'journal_entry_id' => $journal?->id,
            'journal_number' => $journal?->journal_number,
            'journal_date' => $journal?->journal_date?->format('Y-m-d'),

            'description' => $this->description
                ?? $journal?->description,

            'debit' => $this->debit,
            'credit' => $this->credit,

            'running_balance' => $this->running_balance,

            'journal_status' => $journal?->status,
        ];
    }
}
