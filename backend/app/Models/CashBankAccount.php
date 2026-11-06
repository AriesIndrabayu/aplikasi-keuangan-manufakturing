<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashBankAccount extends Model
{
    use SoftDeletes;

    protected $fillable = ['account_id', 'code', 'name', 'account_category', 'bank_name', 'account_number', 'account_holder', 'description', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function account(): BelongsTo { return $this->belongsTo(Account::class); }
}
