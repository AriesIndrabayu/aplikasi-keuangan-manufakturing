<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Permission;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePermissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $permissionId = (int) $this->route('permission');

        return [
            'code' => [
                'required',
                'string',
                'max:100',
                'regex:/^[a-z0-9_]+\.[a-z0-9_]+$/',
                Rule::unique('permissions', 'code')
                    ->ignore($permissionId),
            ],
            'name' => [
                'required',
                'string',
                'max:150',
            ],
            'description' => [
                'nullable',
                'string',
                'max:255',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Kode permission wajib diisi.',
            'code.regex' => 'Format kode permission harus resource.action.',
            'code.unique' => 'Kode permission sudah digunakan.',
            'name.required' => 'Nama permission wajib diisi.',
        ];
    }
}
