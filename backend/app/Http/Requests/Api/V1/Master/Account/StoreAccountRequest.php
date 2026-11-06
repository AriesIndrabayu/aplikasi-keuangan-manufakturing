<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Master\Account;

use App\Models\Account;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge([
                'code' => strtoupper(trim((string) $this->input('code'))),
            ]);
        }

        if ($this->has('name')) {
            $this->merge([
                'name' => trim((string) $this->input('name')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('accounts', 'id')
                    ->whereNull('deleted_at')
                    ->where('is_active', true),
            ],

            'code' => [
                'required',
                'string',
                'size:4',
                'regex:/^[1-5][0-9]{3}$/',
                Rule::unique('accounts', 'code'),
            ],

            'name' => [
                'required',
                'string',
                'max:150',
            ],

            'account_type' => [
                'required',
                Rule::in(Account::ACCOUNT_TYPES),
            ],

            // Optional for backward compatibility.
            // Actual consistency is checked by AccountService.
            'normal_balance' => [
                'sometimes',
                'nullable',
                Rule::in(['debit', 'credit']),
            ],

            'report_mapping' => [
                'sometimes',
                'nullable',
                'array',
            ],

            'report_mapping.sub_section' => [
                'sometimes',
                'nullable',
                'string',
                'max:100',
            ],

            'report_mapping.financial_statement' => [
                'prohibited',
            ],

            'report_mapping.section' => [
                'prohibited',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'is_active' => [
                'sometimes',
                'boolean',
            ],
        ];
    }
}
