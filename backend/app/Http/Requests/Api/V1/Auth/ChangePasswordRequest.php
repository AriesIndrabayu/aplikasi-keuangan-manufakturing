<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Auth;

use Illuminate\Foundation\Http\FormRequest;

final class ChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'current_password' => [
                'required',
                'string',
            ],

            'new_password' => [
                'required',
                'string',
                'min:8',
                'different:current_password',
                'confirmed',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required' => 'Password lama wajib diisi.',

            'new_password.required' => 'Password baru wajib diisi.',

            'new_password.min' => 'Password baru minimal 8 karakter.',

            'new_password.different' => 'Password baru harus berbeda dengan password lama.',

            'new_password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ];
    }
}
