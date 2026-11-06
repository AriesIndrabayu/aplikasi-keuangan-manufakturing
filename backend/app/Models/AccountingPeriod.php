<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountingPeriod extends Model
{
    use SoftDeletes;

    protected $fillable = ['fiscal_year_id', 'period_number', 'name', 'start_date', 'end_date', 'status', 'closed_at'];

    protected function casts(): array
    {
        return ['period_number' => 'integer', 'start_date' => 'date', 'end_date' => 'date', 'closed_at' => 'datetime'];
    }

    public function fiscalYear(): BelongsTo { return $this->belongsTo(FiscalYear::class); }
}
