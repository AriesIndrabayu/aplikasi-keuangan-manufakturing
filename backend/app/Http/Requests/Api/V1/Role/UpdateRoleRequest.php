<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Role;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge([
                'code' => strtoupper(trim((string) $this->input('code'))),
            ]);
        }
    }

    public function rules(): array
    {
        $roleId = (int) $this->route('role');
        $code = (string) $this->input('code');

        return [
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::when(
                    $code !== 'SUPER_ADMIN',
                    Rule::unique('roles', 'code')->ignore($roleId)
                ),
            ],
            'name' => [
                'required',
                'string',
                'max:100',
            ],
            'description' => [
                'nullable',
                'string',
            ],
        ];
    }
}
