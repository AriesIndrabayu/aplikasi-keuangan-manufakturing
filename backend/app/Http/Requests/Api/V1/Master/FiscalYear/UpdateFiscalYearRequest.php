<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Master\FiscalYear;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFiscalYearRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    protected function prepareForValidation(): void
    {
        $data = [];
        foreach (['code', 'name'] as $field) {
            if ($this->exists($field)) {
                $value = trim((string) ($this->input($field) ?? ''));
                $data[$field] = $field === 'code' ? strtoupper($value) : $value;
            }
        }
        if ($data !== []) $this->merge($data);
    }

    public function rules(): array
    {
        $routeParameter = $this->route('fiscal_year');
        $id = $routeParameter instanceof Model ? $routeParameter->getKey() : $routeParameter;
        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('fiscal_years', 'code')->ignore($id)],
            'name' => ['required', 'string', 'max:100'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['end_date.after_or_equal' => 'Tanggal akhir harus sama dengan atau setelah tanggal mulai.'];
    }
}
