<?php

namespace App\Http\Requests\Api\V1\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $user = $this->route('user');

        $userId = is_object($user)
            ? $user->getKey()
            : $user;

        return [
            'nip' => [
                'sometimes',
                'string',
                'max:50',
                Rule::unique('users', 'nip')
                    ->ignore($userId),
            ],

            'name' => [
                'sometimes',
                'string',
                'max:255',
            ],

            'email' => [
                'sometimes',
                'email',
                'max:255',
                Rule::unique('users', 'email')
                    ->ignore($userId),
            ],

            'is_blocked' => [
                'sometimes',
                'boolean',
            ],
        ];
    }
}
