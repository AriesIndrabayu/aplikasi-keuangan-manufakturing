<?php

namespace App\Http\Requests\Api\V1\Foundation;

use Illuminate\Foundation\Http\FormRequest;

class FoundationTestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'message' => [
                'required',
                'string',
                'max:255',
            ],
        ];
    }
}
