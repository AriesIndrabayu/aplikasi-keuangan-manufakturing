<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Budget;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $budgetId = $this->route('budget');

        return [
            'fiscal_year_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:fiscal_years,id',
                Rule::unique('budgets', 'fiscal_year_id')->ignore($budgetId),
            ],
            'code' => [
                'sometimes',
                'required',
                'string',
                'max:30',
                Rule::unique('budgets', 'code')->ignore($budgetId),
            ],
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:150',
            ],
            'notes' => [
                'sometimes',
                'nullable',
                'string',
            ],
        ];
    }
}
