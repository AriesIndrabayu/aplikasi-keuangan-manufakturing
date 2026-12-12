<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\AccountPayable\Bill;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateApBillRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $billId = (int) $this->route('bill');

        return [
            'vendor_id' => [
                'required',
                'integer',
                Rule::exists('vendors', 'id'),
            ],
            'bill_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('ap_bills', 'bill_number')->ignore($billId),
            ],
            'bill_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:bill_date'],
            'notes' => ['nullable', 'string'],

            'details' => ['required', 'array', 'min:1'],
            'details.*.account_id' => [
                'required',
                'integer',
                Rule::exists('accounts', 'id')
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],
            'details.*.description' => ['required', 'string', 'max:255'],
            'details.*.quantity' => ['required', 'numeric', 'gt:0'],
            'details.*.unit' => ['nullable', 'string', 'max:30'],
            'details.*.unit_price' => ['required', 'numeric', 'gte:0'],
            'details.*.discount_amount' => ['sometimes', 'numeric', 'gte:0'],
            'details.*.tax_amount' => ['sometimes', 'numeric', 'gte:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'vendor_id.exists' => 'Supplier dengan ID :input tidak ditemukan.',
            'due_date.after_or_equal' => 'Tanggal jatuh tempo tidak boleh sebelum tanggal tagihan.',
            'details.*.account_id.required' => 'COA wajib dipilih untuk setiap detail tagihan.',
            'details.*.account_id.exists' => 'COA yang dipilih tidak ditemukan, tidak aktif, atau sudah dihapus.',
            'details.*.quantity.gt' => 'Quantity detail harus lebih besar dari 0.',
        ];
    }
}
