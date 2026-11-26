<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Budget;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBudgetLineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'accounting_period_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:accounting_periods,id',
            ],
            'account_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('accounts', 'id')
                    ->whereIn('account_type', ['revenue', 'expense'])
                    ->where('is_active', true),
            ],
            'cost_center_id' => [
                'sometimes',
                'nullable',
                'integer',
                'exists:cost_centers,id',
            ],
            'department_id' => [
                'sometimes',
                'nullable',
                'integer',
                'exists:departments,id',
            ],
            'amount' => [
                'sometimes',
                'required',
                'numeric',
                'min:0',
            ],
        ];
    }
}
