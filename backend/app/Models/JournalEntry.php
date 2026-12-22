<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class JournalEntry extends Model
{
    use SoftDeletes;

    public function isManualDraft(): bool
    {
        return $this->status === 'draft'
            && in_array($this->source_type, ['manual_journal', 'manual'], true)
            && $this->source_id === null
            && $this->reversal_of_id === null
            && $this->posted_at === null
            && $this->posted_by === null
            && ! $this->trashed();
    }

    protected $fillable = [
        'journal_number',
        'journal_date',
        'accounting_period_id',
        'source_type',
        'source_id',
        'description',
        'status',
        'reversal_of_id',
        'posted_at',
        'posted_by',
    ];

    protected $casts = [
        'journal_date' => 'date',
        'posted_at' => 'datetime',
        'accounting_period_id' => 'integer',
        'source_id' => 'integer',
        'reversal_of_id' => 'integer',
        'posted_by' => 'integer',
    ];

    /**
     * Relasi ke periode akuntansi.
     */
    public function accountingPeriod(): BelongsTo
    {
        return $this->belongsTo(AccountingPeriod::class);
    }

    /**
     * Relasi ke detail jurnal.
     */
    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }

    /**
     * User yang melakukan posting.
     */
    public function postedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    /**
     * Relasi ke jurnal asal.
     * Digunakan oleh jurnal pembalik.
     */
    public function reversalOf(): BelongsTo
    {
        return $this->belongsTo(
            self::class,
            'reversal_of_id'
        );
    }

    /**
     * Relasi ke jurnal pembalik.
     * Digunakan oleh jurnal asal.
     */
    public function reversal(): HasOne
    {
        return $this->hasOne(
            self::class,
            'reversal_of_id'
        );
    }

    /**
     * Relasi balik ke Cash Bank Transaction.
     *
     * Foreign key berada di tabel cash_bank_transactions.
     */
    public function cashBankTransaction(): HasOne
    {
        return $this->hasOne(
            CashBankTransaction::class,
            'journal_entry_id'
        );
    }

    /**
     * Relasi balik ke Cash Bank Transfer.
     *
     * Foreign key berada di tabel cash_bank_transfers.
     */
    public function cashBankTransfer(): HasOne
    {
        return $this->hasOne(
            CashBankTransfer::class,
            'journal_entry_id'
        );
    }
}
