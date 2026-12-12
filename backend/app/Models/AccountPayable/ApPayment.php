<?php

namespace App\Models\AccountPayable;

use App\Models\CashBankAccount;
use App\Models\User;
use App\Models\Vendor;
use App\Models\CashBankTransaction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ApPayment extends Model
{
    protected $table = 'ap_payments';

    protected $fillable = [
        'vendor_id',
        'payment_number',
        'payment_date',
        'amount',
        'cash_bank_account_id',
        'payment_method',
        'reference_number',
        'notes',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'payment_date' => 'date',
            'amount' => 'decimal:2',
            'posted_at' => 'datetime',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(
            ApPaymentAllocation::class,
            'ap_payment_id'
        );
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function cashBankAccount(): BelongsTo
    {
        return $this->belongsTo(
            CashBankAccount::class,
            'cash_bank_account_id'
        );
    }

    public function cashBankTransaction(): BelongsTo
    {
        return $this->belongsTo(
            CashBankTransaction::class,
            'cash_bank_transaction_id'
        );
    }
}
