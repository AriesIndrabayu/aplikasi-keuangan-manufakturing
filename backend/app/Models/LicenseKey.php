<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LicenseKey extends Model
{
    /**
     * Database table.
     */
    protected $table = 'license_key';

    /**
     * Primary key.
     */
    protected $primaryKey = 'id';

    /**
     * Primary key is auto-incrementing integer.
     */
    public $incrementing = true;

    /**
     * Primary key type.
     */
    protected $keyType = 'int';

    /**
     * Disable Laravel's default updated_at column.
     *
     * The baseline schema contains created_at only.
     */
    public const UPDATED_AT = null;

    /**
     * Mass assignable attributes.
     *
     * Must follow the Final ERD / migration exactly.
     */
    protected $fillable = [
        'key',
        'expired_date',
        'type_signature',
        'company_name',
        'is_active',
        'is_trial',
        'bind_domain',
        'bind_ip',
        'ecrt',
        'created_at',
        'last_used_at',
        'last_notified_at',
    ];

    /**
     * Attribute casting.
     */
    protected function casts(): array
    {
        return [
            'expired_date' => 'date',
            'is_active' => 'boolean',
            'is_trial' => 'boolean',
            'created_at' => 'datetime',
            'last_used_at' => 'datetime',
            'last_notified_at' => 'datetime',
        ];
    }

    /**
     * Hide sensitive integrity data from serialization.
     */
    protected $hidden = [
        'ecrt',
    ];
}
