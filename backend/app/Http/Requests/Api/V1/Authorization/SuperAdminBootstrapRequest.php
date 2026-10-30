<?php

namespace App\Http\Requests\Api\V1\Authorization;

use Illuminate\Foundation\Http\FormRequest;

class SuperAdminBootstrapRequest extends FormRequest
{
    /**
     * Determine whether the current user is authorized
     * to create a Super Admin account.
     *
     * Authorization is enforced by middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validation rules for Super Admin creation.
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'email' => [
                'required',
                'email',
                'max:255',
            ],

            'nip' => [
                'required',
                'string',
                'max:50',
            ],
        ];
    }
}
