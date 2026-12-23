<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Dashboard;

use Illuminate\Foundation\Http\FormRequest;

class DashboardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach (['date_from', 'date_to', 'as_of_date'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([
                    $field => trim($this->input($field)),
                ]);
            }
        }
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
            'as_of_date' => [
                'sometimes',
                'required',
                'date_format:Y-m-d',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'date_from.required' =>
                'Tanggal awal periode wajib diisi.',
            'date_from.date_format' =>
                'Tanggal awal harus menggunakan format YYYY-MM-DD.',
            'date_to.required' =>
                'Tanggal akhir periode wajib diisi.',
            'date_to.date_format' =>
                'Tanggal akhir harus menggunakan format YYYY-MM-DD.',
            'date_to.after_or_equal' =>
                'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
            'as_of_date.date_format' =>
                'Tanggal posisi saldo harus menggunakan format YYYY-MM-DD.',
        ];
    }
}
