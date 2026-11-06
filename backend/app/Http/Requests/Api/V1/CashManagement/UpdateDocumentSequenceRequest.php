<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\CashManagement;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDocumentSequenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Authorization is enforced by permission middleware on the route.
        return true;
    }

    public function rules(): array
    {
        return [
            'last_number' => ['required', 'integer', 'min:0', 'max:999999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'last_number.required' => 'Nomor terakhir wajib diisi.',
            'last_number.integer' => 'Nomor terakhir harus berupa bilangan bulat.',
            'last_number.min' => 'Nomor terakhir tidak boleh kurang dari nol.',
            'last_number.max' => 'Nomor terakhir terlalu besar.',
        ];
    }
}
