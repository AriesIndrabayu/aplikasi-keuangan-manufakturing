<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\FinancialReports;

use Illuminate\Foundation\Http\FormRequest;

class ChangesInEquityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'date_from' => [
                'required',
                'date_format:Y-m-d',
            ],
            'date_to' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:date_from',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'date_from.required' => 'Tanggal awal periode wajib diisi.',
            'date_from.date_format' => 'Tanggal awal harus menggunakan format YYYY-MM-DD.',
            'date_to.required' => 'Tanggal akhir periode wajib diisi.',
            'date_to.date_format' => 'Tanggal akhir harus menggunakan format YYYY-MM-DD.',
            'date_to.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
        ];
    }
}
