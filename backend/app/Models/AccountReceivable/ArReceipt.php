<?php

namespace App\Models\AccountReceivable;

use App\Models\CashBankAccount;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ArReceipt extends Model
{
    protected $table = 'ar_receipts';

    protected $fillable = [
        'customer_id',
        'receipt_number',
        'receipt_date',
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
            'receipt_date' => 'date',
            'amount' => 'decimal:2',
            'posted_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(
            ArReceiptAllocation::class,
            'ar_receipt_id'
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
}
