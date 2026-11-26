<?php

namespace App\Http\Requests\Api\V1\GeneralLedger;

use Illuminate\Foundation\Http\FormRequest;

class GeneralLedgerSummaryRequest extends FormRequest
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
}
