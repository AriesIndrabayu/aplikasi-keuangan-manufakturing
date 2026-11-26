<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Budget;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'fiscal_year_id' => [
                'required',
                'integer',
                'exists:fiscal_years,id',
                Rule::unique('budgets', 'fiscal_year_id'),
            ],
            'code' => [
                'required',
                'string',
                'max:30',
                'unique:budgets,code',
            ],
            'name' => [
                'required',
                'string',
                'max:150',
            ],
            'notes' => [
                'nullable',
                'string',
            ],
        ];
    }
}
