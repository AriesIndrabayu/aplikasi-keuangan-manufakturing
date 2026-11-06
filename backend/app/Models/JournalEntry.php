<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class JournalEntry extends Model
{
    protected $fillable = [
        'journal_number', 'journal_date', 'accounting_period_id', 'source_type',
        'source_id', 'description', 'status', 'reversal_of_id', 'posted_at', 'posted_by',
    ];

    protected $casts = [
        'journal_date' => 'date', 'posted_at' => 'datetime',
        'accounting_period_id' => 'integer', 'source_id' => 'integer',
        'reversal_of_id' => 'integer', 'posted_by' => 'integer',
    ];

    public function accountingPeriod(): BelongsTo
    {
        return $this->belongsTo(AccountingPeriod::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }

    public function postedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function reversalOf(): BelongsTo
    {
        return $this->belongsTo(
            self::class,
            'reversal_of_id'
        );
    }

    public function reversal(): HasOne
    {
        return $this->hasOne(
            self::class,
            'reversal_of_id'
        );
    }

    public function cashBankTransaction(): HasOne
    {
        return $this->hasOne(CashBankTransaction::class);
    }

    public function cashBankTransfer(): HasOne
    {
        return $this->hasOne(CashBankTransfer::class);
    }
}
