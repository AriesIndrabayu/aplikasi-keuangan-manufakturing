<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Auth;

use Illuminate\Foundation\Http\FormRequest;

final class ForgotPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'identifier' => [
                'required',
                'string',
                'max:255',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'identifier.required' => 'Email atau NIP wajib diisi.',
            'identifier.string' => 'Email atau NIP harus berupa teks.',
            'identifier.max' => 'Email atau NIP maksimal 255 karakter.',
        ];
    }
}
