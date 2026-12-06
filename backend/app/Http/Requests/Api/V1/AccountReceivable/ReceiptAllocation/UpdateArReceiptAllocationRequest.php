<?php

namespace App\Http\Requests\Api\V1\AccountReceivable\ReceiptAllocation;

use Illuminate\Foundation\Http\FormRequest;

class UpdateArReceiptAllocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'allocated_amount' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,2',
            ],
        ];
    }
}
