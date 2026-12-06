<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\AccountReceivable\Invoice;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreArInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')],
            'invoice_number' => ['required', 'string', 'max:50', Rule::unique('ar_invoices', 'invoice_number')],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:invoice_date'],
            'notes' => ['nullable', 'string'],

            'details' => ['required', 'array', 'min:1'],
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
            'customer_id.exists' => 'Pelanggan dengan ID :input tidak ditemukan.',
            'due_date.after_or_equal' => 'Tanggal jatuh tempo tidak boleh sebelum tanggal invoice.',
            'details.*.quantity.gt' => 'Quantity detail harus lebih besar dari 0.',
        ];
    }
}
