<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\GeneralLedger;

use Illuminate\Foundation\Http\FormRequest;

class StoreJournalLinesRequest extends FormRequest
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
        $lines = $this->input('lines');

        if (! is_array($lines)) {
            return;
        }

        foreach ($lines as $index => $line) {
            if (! is_array($line)) {
                continue;
            }

            if (array_key_exists('description', $line)) {
                $line['description'] = $line['description'] === null
                    ? null
                    : trim((string) $line['description']);
            }

            $lines[$index] = $line;
        }

        $this->merge([
            'lines' => $lines,
        ]);
    }

    public function rules(): array
    {
        return [
            'lines' => [
                'required',
                'array',
                'min:1',
            ],

            'lines.*' => [
                'required',
                'array',
            ],

            'lines.*.account_id' => [
                'required',
                'integer',
                'min:1',
            ],

            'lines.*.cost_center_id' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'lines.*.department_id' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'lines.*.description' => [
                'nullable',
                'string',
            ],

            'lines.*.debit' => [
                'bail',
                'required',
                'string',
                'regex:/^\d{1,16}(?:\.\d{1,2})?$/',
            ],

            'lines.*.credit' => [
                'bail',
                'required',
                'string',
                'regex:/^\d{1,16}(?:\.\d{1,2})?$/',
            ],

            // Field yang dikelola oleh backend.
            'lines.*.id' => [
                'prohibited',
            ],

            'lines.*.journal_entry_id' => [
                'prohibited',
            ],
        ];
    }
}
