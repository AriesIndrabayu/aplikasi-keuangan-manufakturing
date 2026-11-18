<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\CashManagement;

use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class UpdateCashBankTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalisasi data sebelum validasi.
     */
    protected function prepareForValidation(): void
    {
        $data = [];

        if ($this->has('transaction_type')) {
            $data['transaction_type'] = strtolower(
                trim((string) $this->input('transaction_type'))
            );
        }

        if ($this->has('transaction_date')) {
            $data['transaction_date'] = trim(
                (string) $this->input('transaction_date')
            );
        }

        if ($this->has('reference_number')) {
            $value = $this->input('reference_number');

            $data['reference_number'] = $value === null
                ? null
                : trim((string) $value);
        }

        if ($this->has('description')) {
            $value = $this->input('description');

            $data['description'] = $value === null
                ? null
                : trim((string) $value);
        }

        if (! empty($data)) {
            $this->merge($data);
        }
    }

    public function rules(): array
    {
        return [
            'transaction_type' => [
                'required',
                Rule::in([
                    'cash_in',
                    'cash_out',
                    'bank_in',
                    'bank_out',
                ]),
            ],

            'transaction_date' => [
                'required',
                'date_format:Y-m-d',
            ],

            'cash_bank_account_id' => [
                'required',
                'integer',
                Rule::exists('cash_bank_accounts', 'id')
                    ->whereNull('deleted_at')
                    ->where('is_active', true),
            ],

            'contra_account_id' => [
                'required',
                'integer',
                Rule::exists('accounts', 'id')
                    ->whereNull('deleted_at')
                    ->where('is_active', true),
            ],

            'amount' => [
                'bail',
                'required',
                'string',
                function ($attribute, $value, $fail) {
                    try {
                        if (! Money::isPositive($value)) {
                            $fail('Nominal harus lebih besar dari nol.');
                        }
                    } catch (InvalidArgumentException) {
                        $fail(
                            'Nominal harus berupa angka positif dengan maksimal '
                            .'16 digit sebelum desimal dan 2 digit setelah desimal.'
                        );
                    }
                },
            ],

            'reference_number' => [
                'nullable',
                'string',
                'max:100',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            // Field yang dikelola oleh backend.
            'document_number' => [
                'prohibited',
            ],

            'accounting_period_id' => [
                'prohibited',
            ],

            'status' => [
                'prohibited',
            ],

            'journal_entry_id' => [
                'prohibited',
            ],

            'posted_at' => [
                'prohibited',
            ],

            'posted_by' => [
                'prohibited',
            ],

            'deleted_at' => [
                'prohibited',
            ],
        ];
    }
}
