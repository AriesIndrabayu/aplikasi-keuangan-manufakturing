<?php

namespace App\Http\Requests\Api\V1\AccountReceivable\Receipt;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreArReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'receipt_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('ar_receipts', 'receipt_number'),
            ],
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'receipt_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'cash_bank_account_id' => [
                'required',
                'integer',
                'exists:cash_bank_accounts,id',
            ],
            'payment_method' => ['nullable', 'string', 'max:30'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
