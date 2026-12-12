<?php

namespace App\Models\AccountPayable;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApPaymentAllocation extends Model
{
    protected $table = 'ap_payment_allocations';

    protected $fillable = [
        'ap_payment_id',
        'ap_bill_id',
        'allocated_amount',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'allocated_amount' => 'decimal:2',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(
            ApPayment::class,
            'ap_payment_id'
        );
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(
            ApBill::class,
            'ap_bill_id'
        );
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }
}
