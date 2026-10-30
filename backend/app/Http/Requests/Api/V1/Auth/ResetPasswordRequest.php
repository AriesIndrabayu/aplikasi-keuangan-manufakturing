<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Auth;

use Illuminate\Foundation\Http\FormRequest;

final class ResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reset_token' => [
                'required',
                'string',
            ],
            'otp' => [
                'required',
                'digits:6',
            ],
            'new_password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'reset_token.required' => 'Reset token wajib diisi.',
            'reset_token.string' => 'Reset token harus berupa teks.',

            'otp.required' => 'OTP wajib diisi.',
            'otp.digits' => 'OTP harus terdiri dari 6 digit.',

            'new_password.required' => 'Password baru wajib diisi.',
            'new_password.string' => 'Password baru harus berupa teks.',
            'new_password.min' => 'Password baru minimal 8 karakter.',
            'new_password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ];
    }
}
