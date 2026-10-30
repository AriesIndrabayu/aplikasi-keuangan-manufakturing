<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Auth;

use Illuminate\Foundation\Http\FormRequest;

final class VerifyResetPasswordRequest extends FormRequest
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
        ];
    }

    public function messages(): array
    {
        return [
            'reset_token.required' => 'Reset token wajib diisi.',
            'reset_token.string' => 'Reset token harus berupa teks.',
            'otp.required' => 'OTP wajib diisi.',
            'otp.digits' => 'OTP harus terdiri dari 6 digit.',
        ];
    }
}
