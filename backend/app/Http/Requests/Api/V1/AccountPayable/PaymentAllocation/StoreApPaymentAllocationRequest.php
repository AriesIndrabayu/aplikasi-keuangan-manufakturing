<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\AccountPayable\PaymentAllocation;

use Illuminate\Foundation\Http\FormRequest;

class StoreApPaymentAllocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'bill_id' => ['required', 'integer', 'min:1'],
            'allocated_amount' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,2',
            ],
        ];
    }
}
