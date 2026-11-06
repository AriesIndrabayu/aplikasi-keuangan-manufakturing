<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CashBankTransfer extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'document_number', 'transaction_date', 'source_account_id', 'destination_account_id',
        'accounting_period_id', 'amount', 'reference_number', 'description', 'status',
        'journal_entry_id', 'posted_at', 'posted_by',
    ];

    protected $casts = [
        'transaction_date' => 'date', 'amount' => 'decimal:2',
        'source_account_id' => 'integer', 'destination_account_id' => 'integer',
        'accounting_period_id' => 'integer', 'journal_entry_id' => 'integer',
        'posted_at' => 'datetime', 'posted_by' => 'integer',
    ];

    public function sourceAccount(): BelongsTo { return $this->belongsTo(CashBankAccount::class, 'source_account_id'); }
    public function destinationAccount(): BelongsTo { return $this->belongsTo(CashBankAccount::class, 'destination_account_id'); }
    public function accountingPeriod(): BelongsTo { return $this->belongsTo(AccountingPeriod::class); }
    public function journalEntry(): BelongsTo { return $this->belongsTo(JournalEntry::class); }
    public function postedBy(): BelongsTo { return $this->belongsTo(User::class, 'posted_by'); }
}
