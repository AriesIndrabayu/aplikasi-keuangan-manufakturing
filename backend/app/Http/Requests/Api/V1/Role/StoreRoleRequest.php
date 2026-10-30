<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Role;

// use App\Exceptions\Api\BusinessException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoleRequest extends FormRequest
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
        $code = strtoupper(trim((string) $this->input('code')));

        return [
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::when(
                    $code !== 'SUPER_ADMIN',
                    ['unique:roles,code']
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

    // public function withValidator(Validator $validator): void
    // {
    //     $validator->after(function (Validator $validator): void {
    //         if ($this->input('code') === 'SUPER_ADMIN') {
    //             throw new BusinessException(
    //                 errorCode: 'SUPER_ADMIN_ROLE_PROTECTED',
    //                 status: 403,
    //             );
    //         }
    //     });
    // }
}
