<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Menu;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge([
                'code' => strtoupper(
                    trim((string) $this->input('code'))
                ),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'parent_id' => [
                'nullable',
                'integer',
                'exists:menus,id',
            ],

            'code' => [
                'required',
                'string',
                'max:100',
                Rule::unique('menus', 'code'),
            ],

            'name' => [
                'required',
                'string',
                'max:150',
            ],

            'route_name' => [
                'nullable',
                'string',
                'max:150',
            ],

            'icon' => [
                'nullable',
                'string',
                'max:100',
            ],

            'sort_order' => [
                'nullable',
                'integer',
            ],

            'is_active' => [
                'sometimes',
                'boolean',
            ],
        ];
    }
}
