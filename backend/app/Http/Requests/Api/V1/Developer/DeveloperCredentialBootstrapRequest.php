<?php

namespace App\Http\Requests\Api\V1\Developer;

use Illuminate\Foundation\Http\FormRequest;

class DeveloperCredentialBootstrapRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'developer_key' => [
                'required',
                'string',
                'max:100',
            ],

            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'password' => [
                'required',
                'string',
                'min:12',
                'max:255',
            ],

            'developer_secret' => [
                'required',
                'string',
                'size:64',
            ],
        ];
    }
}
