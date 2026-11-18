<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\CashManagement;

use Illuminate\Foundation\Http\FormRequest;

class CashBankBalanceRequest extends FormRequest
{
    /**
     * Menentukan apakah request diizinkan.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalisasi input sebelum validasi.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'date_from' => is_string($this->input('date_from'))
                ? trim($this->input('date_from'))
                : $this->input('date_from'),

            'date_to' => is_string($this->input('date_to'))
                ? trim($this->input('date_to'))
                : $this->input('date_to'),
        ]);
    }

    /**
     * Aturan validasi request.
     */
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

    /**
     * Pesan validasi dalam Bahasa Indonesia.
     */
    public function messages(): array
    {
        return [
            'date_from.required' => 'Tanggal awal wajib diisi.',

            'date_from.date_format' => 'Format tanggal awal harus YYYY-MM-DD.',

            'date_to.required' => 'Tanggal akhir wajib diisi.',

            'date_to.date_format' => 'Format tanggal akhir harus YYYY-MM-DD.',

            'date_to.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
        ];
    }

    /**
     * Nama atribut untuk pesan validasi.
     */
    public function attributes(): array
    {
        return [
            'date_from' => 'tanggal awal',
            'date_to' => 'tanggal akhir',
        ];
    }
}
