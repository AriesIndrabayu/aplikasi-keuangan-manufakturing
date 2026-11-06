<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CashBankTransaction extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'document_number', 'transaction_type', 'transaction_date', 'cash_bank_account_id',
        'contra_account_id', 'accounting_period_id', 'amount', 'reference_number',
        'description', 'status', 'journal_entry_id', 'posted_at', 'posted_by',
    ];

    protected $casts = [
        'transaction_date' => 'date', 'amount' => 'decimal:2',
        'cash_bank_account_id' => 'integer', 'contra_account_id' => 'integer',
        'accounting_period_id' => 'integer', 'journal_entry_id' => 'integer',
        'posted_at' => 'datetime', 'posted_by' => 'integer',
    ];

    public function cashBankAccount(): BelongsTo { return $this->belongsTo(CashBankAccount::class); }
    public function contraAccount(): BelongsTo { return $this->belongsTo(Account::class, 'contra_account_id'); }
    public function accountingPeriod(): BelongsTo { return $this->belongsTo(AccountingPeriod::class); }
    public function journalEntry(): BelongsTo { return $this->belongsTo(JournalEntry::class); }
    public function postedBy(): BelongsTo { return $this->belongsTo(User::class, 'posted_by'); }
}
