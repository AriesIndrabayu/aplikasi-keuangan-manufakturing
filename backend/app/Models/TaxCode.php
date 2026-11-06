<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TaxCode extends Model
{
    use SoftDeletes;

    protected $fillable = ['code', 'name', 'tax_type', 'rate', 'description', 'is_active'];

    protected function casts(): array
    {
        return ['rate' => 'decimal:4', 'is_active' => 'boolean'];
    }

    public function vendors(): HasMany { return $this->hasMany(Vendor::class); }
    public function customers(): HasMany { return $this->hasMany(Customer::class); }
}
