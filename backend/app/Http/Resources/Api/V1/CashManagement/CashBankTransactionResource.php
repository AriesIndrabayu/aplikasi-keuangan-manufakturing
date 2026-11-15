<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1\CashManagement;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CashBankTransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'document_number' => $this->document_number,
            'transaction_type' => $this->transaction_type,
            'transaction_date' => $this->transaction_date?->format('Y-m-d'),

            'cash_bank_account_id' => $this->cash_bank_account_id,
            'contra_account_id' => $this->contra_account_id,
            'accounting_period_id' => $this->accounting_period_id,

            'amount' => $this->amount,

            'reference_number' => $this->reference_number,
            'description' => $this->description,

            'status' => $this->status,

            'cash_bank_account' => $this->whenLoaded(
                'cashBankAccount',
                function () {
                    if ($this->cashBankAccount === null) {
                        return null;
                    }

                    return [
                        'id' => $this->cashBankAccount->id,
                        'code' => $this->cashBankAccount->code,
                        'name' => $this->cashBankAccount->name,
                        'account_category' => $this->cashBankAccount->account_category,

                        'account' => $this->cashBankAccount->account
                            ? [
                                'id' => $this->cashBankAccount->account->id,
                                'code' => $this->cashBankAccount->account->code,
                                'name' => $this->cashBankAccount->account->name,
                            ]
                            : null,
                    ];
                }
            ),

            'contra_account' => $this->whenLoaded(
                'contraAccount',
                function () {
                    if ($this->contraAccount === null) {
                        return null;
                    }

                    return [
                        'id' => $this->contraAccount->id,
                        'code' => $this->contraAccount->code,
                        'name' => $this->contraAccount->name,
                        'account_type' => $this->contraAccount->account_type,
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

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'deleted_at' => $this->deleted_at,
        ];
    }
}
