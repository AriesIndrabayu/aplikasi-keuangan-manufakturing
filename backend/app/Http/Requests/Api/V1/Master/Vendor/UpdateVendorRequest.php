<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Master\Vendor;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVendorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $data = [];

        foreach ([
            'code',
            'name',
            'vendor_type',
            'tax_number',
            'address',
            'phone',
            'email',
        ] as $field) {
            if ($this->exists($field)) {
                $value = $this->input($field);

                $value = $value === null
                    ? null
                    : trim((string) $value);

                if ($value === '') {
                    $value = null;
                }

                $data[$field] = $value;
            }
        }

        if (isset($data['code'])) {
            $data['code'] = strtoupper($data['code']);
        }

        if (isset($data['email'])) {
            $data['email'] = strtolower($data['email']);
        }

        if ($data !== []) {
            $this->merge($data);
        }
    }

    public function rules(): array
    {
        $routeParameter = $this->route('vendor');

        $vendorId = $routeParameter instanceof Model
            ? $routeParameter->getKey()
            : $routeParameter;

        return [
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('vendors', 'code')->ignore($vendorId),
            ],

            'name' => [
                'required',
                'string',
                'max:150',
            ],

            'vendor_type' => [
                'required',
                'string',
                Rule::in(['local', 'import']),
            ],

            'tax_code_id' => [
                'nullable',
                'integer',
                Rule::exists('tax_codes', 'id')
                    ->whereNull('deleted_at')
                    ->where('is_active', true),
            ],

            'tax_number' => [
                'nullable',
                'string',
                'max:50',
            ],

            'address' => [
                'nullable',
                'string',
            ],

            'phone' => [
                'nullable',
                'string',
                'max:30',
            ],

            'email' => [
                'nullable',
                'email',
                'max:150',
            ],

            'is_active' => [
                'sometimes',
                'boolean',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'tax_code_id.exists' => 'Tax Code tidak ditemukan, sudah dihapus, atau tidak aktif.',
            'vendor_type.required' => 'Jenis vendor wajib dipilih.',
            'vendor_type.in' => 'Jenis vendor hanya boleh local atau import.',
        ];
    }
}
