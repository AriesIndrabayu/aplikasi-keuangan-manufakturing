<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Master\CashBankAccount;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCashBankAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $data = [];

        if ($this->has('code')) {
            $data['code'] = strtoupper(trim((string) $this->input('code')));
        }

        if ($this->has('name')) {
            $data['name'] = trim((string) $this->input('name'));
        }

        if ($this->has('bank_name')) {
            $data['bank_name'] = trim((string) $this->input('bank_name'));
        }

        if ($this->has('account_number')) {
            $data['account_number'] = trim((string) $this->input('account_number'));
        }

        if ($this->has('account_holder')) {
            $data['account_holder'] = trim((string) $this->input('account_holder'));
        }

        if (! empty($data)) {
            $this->merge($data);
        }
    }

    public function rules(): array
    {
        return [
            'account_id' => [
                'required',
                'integer',
                Rule::exists('accounts', 'id'),
            ],

            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('cash_bank_accounts', 'code'),
            ],

            'name' => [
                'required',
                'string',
                'max:150',
            ],

            'account_category' => [
                'required',
                Rule::in(['cash', 'bank']),
            ],

            'bank_name' => [
                'nullable',
                'string',
                'max:100',
                'required_if:account_category,bank',
            ],

            'account_number' => [
                'nullable',
                'string',
                'max:50',
                'required_if:account_category,bank',
            ],

            'account_holder' => [
                'nullable',
                'string',
                'max:150',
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
