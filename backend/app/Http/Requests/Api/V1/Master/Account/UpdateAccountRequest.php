<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Master\Account;

use App\Models\Account;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAccountRequest extends FormRequest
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
        $accountId = (int) $this->route('account');

        return [
            'parent_id' => [
                'nullable',
                'integer',
                Rule::notIn([$accountId]),
                Rule::exists('accounts', 'id')
                    ->whereNull('deleted_at')
                    ->where('is_active', true),
            ],

            'code' => [
                'required',
                'string',
                'size:4',
                'regex:/^[1-5][0-9]{3}$/',
                Rule::unique('accounts', 'code')->ignore($accountId),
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
