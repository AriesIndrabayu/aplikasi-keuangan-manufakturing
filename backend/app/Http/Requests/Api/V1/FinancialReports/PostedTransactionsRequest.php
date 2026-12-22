<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\FinancialReports;

use Illuminate\Foundation\Http\FormRequest;

class PostedTransactionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $dateToRules = [
            'nullable',
            'date_format:Y-m-d',
        ];

        if ($this->filled('date_from')) {
            $dateToRules[] = 'after_or_equal:date_from';
        }

        return [
            'date_from' => [
                'nullable',
                'date_format:Y-m-d',
            ],
            'date_to' => $dateToRules,
            'account_id' => [
                'nullable',
                'integer',
                'exists:accounts,id',
            ],
            'search' => [
                'nullable',
                'string',
                'max:255',
            ],
            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'date_from.date_format' => 'Tanggal awal harus menggunakan format YYYY-MM-DD.',
            'date_to.date_format' => 'Tanggal akhir harus menggunakan format YYYY-MM-DD.',
            'date_to.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
            'account_id.integer' => 'ID akun harus berupa angka.',
            'account_id.exists' => 'Akun yang dipilih tidak ditemukan.',
            'search.string' => 'Kata kunci pencarian harus berupa teks.',
            'search.max' => 'Kata kunci pencarian maksimal 255 karakter.',
            'per_page.integer' => 'Jumlah data per halaman harus berupa angka.',
            'per_page.min' => 'Jumlah data per halaman minimal 1.',
            'per_page.max' => 'Jumlah data per halaman maksimal 100.',
        ];
    }
}
