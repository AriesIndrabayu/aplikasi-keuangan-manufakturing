<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\AccountPayable\Payment;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateApPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // payment_number sengaja tidak dapat diubah saat update.
            'vendor_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('vendors', 'id'),
            ],
            'payment_date' => ['sometimes', 'required', 'date'],
            'amount' => ['sometimes', 'required', 'numeric', 'gt:0'],
            'cash_bank_account_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('cash_bank_accounts', 'id'),
            ],
            'payment_method' => ['sometimes', 'nullable', 'string', 'max:30'],
            'reference_number' => ['sometimes', 'nullable', 'string', 'max:100'],
            'notes' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
