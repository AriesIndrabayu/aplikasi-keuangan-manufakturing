<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1\CashManagement;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CashBankTransferResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'document_number' => $this->document_number,
            'transaction_date' => $this->transaction_date?->format('Y-m-d'),

            'source_account_id' => $this->source_account_id,
            'destination_account_id' => $this->destination_account_id,
            'accounting_period_id' => $this->accounting_period_id,

            'amount' => $this->amount,

            'reference_number' => $this->reference_number,
            'description' => $this->description,

            'status' => $this->status,

            'source_account' => $this->whenLoaded(
                'sourceAccount',
                function () {
                    if ($this->sourceAccount === null) {
                        return null;
                    }

                    return [
                        'id' => $this->sourceAccount->id,
                        'code' => $this->sourceAccount->code,
                        'name' => $this->sourceAccount->name,
                        'account_category' => $this->sourceAccount->account_category,

                        'account' => $this->sourceAccount->account
                            ? [
                                'id' => $this->sourceAccount->account->id,
                                'code' => $this->sourceAccount->account->code,
                                'name' => $this->sourceAccount->account->name,
                            ]
                            : null,
                    ];
                }
            ),

            'destination_account' => $this->whenLoaded(
                'destinationAccount',
                function () {
                    if ($this->destinationAccount === null) {
                        return null;
                    }

                    return [
                        'id' => $this->destinationAccount->id,
                        'code' => $this->destinationAccount->code,
                        'name' => $this->destinationAccount->name,
                        'account_category' => $this->destinationAccount->account_category,

                        'account' => $this->destinationAccount->account
                            ? [
                                'id' => $this->destinationAccount->account->id,
                                'code' => $this->destinationAccount->account->code,
                                'name' => $this->destinationAccount->account->name,
                            ]
                            : null,
                    ];
                }
            ),

            'accounting_period' => $this->whenLoaded(
                'accountingPeriod',
                function () {
                    if ($this->accountingPeriod === null) {
                        return null;
                    }

                    return [
                        'id' => $this->accountingPeriod->id,
                        'name' => $this->accountingPeriod->name,
                        'start_date' => $this->accountingPeriod->start_date?->format('Y-m-d'),
                        'end_date' => $this->accountingPeriod->end_date?->format('Y-m-d'),
                        'status' => $this->accountingPeriod->status,
                    ];
                }
            ),

            'journal_entry' => $this->whenLoaded(
                'journalEntry',
                function () {
                    if ($this->journalEntry === null) {
                        return null;
                    }

                    return [
                        'id' => $this->journalEntry->id,
                        'journal_number' => $this->journalEntry->journal_number,
                        'journal_date' => $this->journalEntry->journal_date?->format('Y-m-d'),
                        'status' => $this->journalEntry->status,

                        'reversal' => $this->journalEntry->reversal
                            ? [
                                'id' => $this->journalEntry->reversal->id,
                                'journal_number' => $this->journalEntry->reversal->journal_number,
                                'journal_date' => $this->journalEntry->reversal->journal_date?->format('Y-m-d'),
                                'status' => $this->journalEntry->reversal->status,
                            ]
                            : null,
                    ];
                }
            ),

            'posted_at' => $this->posted_at,
            'posted_by' => $this->posted_by,

            'posted_by_user' => $this->whenLoaded(
                'postedBy',
                function () {
                    if ($this->postedBy === null) {
                        return null;
                    }

                    return [
                        'id' => $this->postedBy->id,
                        'name' => $this->postedBy->name,
                        'email' => $this->postedBy->email,
                    ];
                }
            ),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'deleted_at' => $this->when(
                $this->resource->trashed(),
                $this->deleted_at
            ),

        ];
    }
}
