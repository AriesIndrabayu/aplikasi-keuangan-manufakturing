<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CashBankAccount extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'account_id',
        'code',
        'name',
        'account_category',
        'bank_name',
        'account_number',
        'account_holder',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(
            CashBankTransaction::class,
            'cash_bank_account_id'
        );
    }

    public function outgoingTransfers(): HasMany
    {
        return $this->hasMany(
            CashBankTransfer::class,
            'source_account_id'
        );
    }

    public function incomingTransfers(): HasMany
    {
        return $this->hasMany(
            CashBankTransfer::class,
            'destination_account_id'
        );
    }
}
