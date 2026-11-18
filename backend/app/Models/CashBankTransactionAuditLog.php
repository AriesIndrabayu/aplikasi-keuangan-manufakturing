<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashBankTransactionAuditLog extends Model
{
    protected $table = 'cash_bank_transaction_audit_logs';

    public $timestamps = false;

    protected $fillable = [
        'cash_bank_transaction_id',
        'document_number',
        'action',
        'actor_id',
        'before_data',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'cash_bank_transaction_id' => 'integer',
            'actor_id' => 'integer',
            'before_data' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
