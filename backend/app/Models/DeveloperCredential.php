<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeveloperCredential extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'developer_credentials';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'developer_key',
        'name',
        'password',
        'developer_secret',
        'is_active',
        'last_authenticated_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     */
    protected $hidden = [
        'password',
        'developer_secret',
    ];

    /**
     * The attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_authenticated_at' => 'datetime',
        ];
    }
}
