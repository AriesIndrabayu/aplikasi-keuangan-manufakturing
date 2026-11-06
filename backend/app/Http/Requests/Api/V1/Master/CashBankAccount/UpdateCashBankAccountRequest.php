<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Master\CashBankAccount;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCashBankAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $data = [];

        foreach ([
            'code',
            'name',
            'bank_name',
            'account_number',
            'account_holder',
        ] as $field) {
            if ($this->has($field)) {
                $value = $this->input($field);

                $data[$field] = $value === null
                    ? null
                    : trim((string) $value);
            }
        }

        if (isset($data['code'])) {
            $data['code'] = strtoupper($data['code']);
        }

        if (! empty($data)) {
            $this->merge($data);
        }
    }

    public function rules(): array
    {
        $routeParameter = $this->route('cash_bank_account');

        $cashBankAccountId = $routeParameter instanceof Model
        ? $routeParameter->getKey()
        : $routeParameter;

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
                Rule::unique('cash_bank_accounts', 'code')
                    ->ignore($cashBankAccountId),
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
