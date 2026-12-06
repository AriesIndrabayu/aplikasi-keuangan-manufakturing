<?php

namespace App\Http\Requests\Api\V1\AccountReceivable\ReceiptAllocation;

use Illuminate\Foundation\Http\FormRequest;

class StoreArReceiptAllocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'invoice_id' => ['required', 'integer', 'min:1'],
            'allocated_amount' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,2',
            ],
        ];
    }
}
