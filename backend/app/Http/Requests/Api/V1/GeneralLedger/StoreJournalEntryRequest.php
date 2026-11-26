<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\GeneralLedger;

use Illuminate\Foundation\Http\FormRequest;

class StoreJournalEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalisasi input sebelum validasi.
     */
    protected function prepareForValidation(): void
    {
        $data = [];

        if ($this->has('journal_date')) {
            $data['journal_date'] = trim(
                (string) $this->input('journal_date')
            );
        }

        if ($this->has('source_type')) {
            $data['source_type'] = trim(
                (string) $this->input('source_type')
            );
        }

        if ($this->has('description')) {
            $value = $this->input('description');

            $data['description'] = $value === null
                ? null
                : trim((string) $value);
        }

        if ($data !== []) {
            $this->merge($data);
        }
    }

    public function rules(): array
    {
        return [
            'journal_date' => [
                'required',
                'date_format:Y-m-d',
            ],

            'source_type' => [
                'required',
                'string',
                'max:100',
            ],

            'source_id' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            // Field yang dikelola oleh backend.
            'journal_number' => [
                'prohibited',
            ],

            'accounting_period_id' => [
                'prohibited',
            ],

            'status' => [
                'prohibited',
            ],

            'reversal_of_id' => [
                'prohibited',
            ],

            'posted_at' => [
                'prohibited',
            ],

            'posted_by' => [
                'prohibited',
            ],
        ];
    }
}
