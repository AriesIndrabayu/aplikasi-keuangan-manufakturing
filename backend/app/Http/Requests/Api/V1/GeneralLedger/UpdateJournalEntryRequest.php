<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\GeneralLedger;

class UpdateJournalEntryRequest extends StoreJournalLinesRequest
{
    protected function prepareForValidation(): void
    {
        // Jangan mengubah array / objek menjadi teks ketika input tidak valid.
        if (is_string($this->input('description'))) {
            $this->merge(['description' => trim($this->input('description'))]);
        }
    }

    public function rules(): array
    {
        return [
            ...parent::rules(),
            'draft_version' => ['required', 'integer', 'min:1'],
            'journal_date' => ['required', 'date_format:Y-m-d'],
            'description' => ['present', 'nullable', 'string', 'max:10000'],
            'journal_number' => ['missing'],
            'accounting_period_id' => ['missing'],
            'source_type' => ['missing'],
            'source_id' => ['missing'],
            'status' => ['missing'],
            'reversal_of_id' => ['missing'],
            'posted_by' => ['missing'],
            'posted_at' => ['missing'],
            'deleted_at' => ['missing'],

            // PUT mengirim seluruh baris. Tanpa id berarti menambah baris.
            'lines' => ['present', 'array', 'list'],
            'lines.*' => ['required', 'array:id,account_id,cost_center_id,department_id,description,debit,credit'],
            'lines.*.id' => ['sometimes', 'integer', 'min:1', 'distinct'],
            'lines.*.cost_center_id' => ['present', 'nullable', 'integer', 'min:1'],
            'lines.*.department_id' => ['present', 'nullable', 'integer', 'min:1'],
            'lines.*.description' => ['present', 'nullable', 'string', 'max:255'],
        ];
    }
}
