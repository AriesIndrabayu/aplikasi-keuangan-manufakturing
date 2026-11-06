<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Master\TaxCode;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaxCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $data = [];

        foreach (['code', 'name', 'tax_type', 'description'] as $field) {
            if ($this->has($field)) {
                $value = $this->input($field);

                $data[$field] = $value === null
                    ? null
                    : trim((string) $value);
            }
        }

        if (isset($data['code'])) {
            $data['code'] = strtoupper($data['code']);
        }

        if (isset($data['description']) && $data['description'] === '') {
            $data['description'] = null;
        }

        if ($data !== []) {
            $this->merge($data);
        }
    }

    public function rules(): array
    {
        return [
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('tax_codes', 'code'),
            ],
            'name' => [
                'required',
                'string',
                'max:150',
            ],
            'tax_type' => [
                'required',
                'string',
                'max:30',
            ],
            'rate' => [
                'required',
                'numeric',
                'between:0,100',
            ],
            'description' => [
                'nullable',
                'string',
            ],
            'is_active' => [
                'sometimes',
                'boolean',
            ],
        ];
    }
}
