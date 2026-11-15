<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CashBankTransfer extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'transaction_date',
        'source_account_id',
        'destination_account_id',
        'amount',
        'reference_number',
        'description',
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'amount' => 'decimal:2',
        'source_account_id' => 'integer',
        'destination_account_id' => 'integer',
        'accounting_period_id' => 'integer',
        'journal_entry_id' => 'integer',
        'posted_at' => 'datetime',
        'posted_by' => 'integer',
    ];

    /**
     * Akun kas/bank sumber transfer.
     */
    public function sourceAccount(): BelongsTo
    {
        return $this->belongsTo(
            CashBankAccount::class,
            'source_account_id'
        );
    }

    /**
     * Akun kas/bank tujuan transfer.
     */
    public function destinationAccount(): BelongsTo
    {
        return $this->belongsTo(
            CashBankAccount::class,
            'destination_account_id'
        );
    }

    /**
     * Periode akuntansi transaksi.
     */
    public function accountingPeriod(): BelongsTo
    {
        return $this->belongsTo(AccountingPeriod::class);
    }

    /**
     * Journal Entry hasil posting.
     */
    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }

    /**
     * User yang melakukan posting.
     */
    public function postedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }
}
