<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\FinancialReports;

use Illuminate\Foundation\Http\FormRequest;

class BalanceSheetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'as_of_date' => [
                'required',
                'date_format:Y-m-d',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'as_of_date.required' => 'Tanggal laporan wajib diisi.',
            'as_of_date.date_format' => 'Tanggal laporan harus menggunakan format YYYY-MM-DD.',
        ];
    }
}
