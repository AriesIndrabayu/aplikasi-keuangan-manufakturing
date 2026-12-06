<?php

namespace App\Http\Requests\Api\V1\AccountReceivable\Receipt;

use Illuminate\Foundation\Http\FormRequest;

class UpdateArReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // receipt_number sengaja tidak dapat diubah saat update.
            'customer_id' => ['sometimes', 'required', 'integer', 'exists:customers,id'],
            'receipt_date' => ['sometimes', 'required', 'date'],
            'amount' => ['sometimes', 'required', 'numeric', 'gt:0'],
            'cash_bank_account_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:cash_bank_accounts,id',
            ],
            'payment_method' => ['sometimes', 'nullable', 'string', 'max:30'],
            'reference_number' => ['sometimes', 'nullable', 'string', 'max:100'],
            'notes' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
