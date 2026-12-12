<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\AccountPayable\Payment;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreApPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'payment_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('ap_payments', 'payment_number'),
            ],
            'vendor_id' => [
                'required',
                'integer',
                Rule::exists('vendors', 'id'),
            ],
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'cash_bank_account_id' => [
                'required',
                'integer',
                Rule::exists('cash_bank_accounts', 'id'),
            ],
            'payment_method' => ['nullable', 'string', 'max:30'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'vendor_id.exists' => 'Supplier dengan ID :input tidak ditemukan.',
            'payment_number.unique' => 'Nomor pembayaran sudah digunakan.',
            'amount.gt' => 'Nominal pembayaran harus lebih besar dari 0.',
        ];
    }
}
