<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Master\AccountingPeriod;

use App\Models\FiscalYear;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAccountingPeriodRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    protected function prepareForValidation(): void
    {
        $data = [];
        if ($this->exists('name')) $data['name'] = trim((string) ($this->input('name') ?? ''));
        if ($this->exists('status')) $data['status'] = strtolower(trim((string) $this->input('status')));
        if ($data !== []) $this->merge($data);
    }

    public function rules(): array
    {
        return [
            'fiscal_year_id' => ['required', 'integer', Rule::exists('fiscal_years', 'id')->whereNull('deleted_at')],
            'period_number' => ['required', 'integer', 'between:1,12', Rule::unique('accounting_periods', 'period_number')->where(fn ($q) => $q->where('fiscal_year_id', $this->input('fiscal_year_id')))->ignore($this->route('accounting_period'))],
            'name' => ['required', 'string', 'max:50'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'status' => ['sometimes', Rule::in(['open', 'closed'])],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $yearId = $this->input('fiscal_year_id');
            $start = $this->input('start_date');
            $end = $this->input('end_date');
            if (!$yearId || !$start || !$end) return;
            $year = FiscalYear::query()->find($yearId);
            if (!$year) return;
            if ($start < $year->start_date->toDateString() || $end > $year->end_date->toDateString()) {
                $validator->errors()->add('start_date', 'Rentang tanggal Accounting Period harus berada di dalam rentang Fiscal Year.');
            }
        });
    }
}
