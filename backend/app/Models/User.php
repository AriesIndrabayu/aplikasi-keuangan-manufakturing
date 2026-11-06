<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nip',
        'name',
        'email',
        'password_hash',
        'ecrt',
        'is_blocked',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password_hash',
        'remember_token',
        'ecrt',
        'developer_seed',
        'reset_password_token',
        'reset_password_otp',
        'reset_password_device_fingerprint',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password_hash' => 'hashed',
            'is_developer' => 'boolean',
            'is_blocked' => 'boolean',
            'last_login_at' => 'datetime',
            'last_failed_login_at' => 'datetime',
            'blocked_until' => 'datetime',
            'last_token_refresh_at' => 'datetime',
            'reset_password_expires_at' => 'datetime',
            'reset_password_otp_expires_at' => 'datetime',
            'reset_password_otp_last_sent_at' => 'datetime',
            'failed_login_attempts' => 'integer',
            'reset_password_otp_attempts' => 'integer',
            'reset_password_otp_resend_count' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            Role::class,
            'role_user',
            'user_id',
            'role_id'
        );
    }

    public function getAuthPassword(): string
    {
        return (string) $this->password_hash;
    }

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims(): array
    {
        return [];
    }

    public function postedJournalEntries(): HasMany
    {
        return $this->hasMany(JournalEntry::class, 'posted_by');
    }

    public function postedCashBankTransactions(): HasMany
    {
        return $this->hasMany(CashBankTransaction::class, 'posted_by');
    }

    public function postedCashBankTransfers(): HasMany
    {
        return $this->hasMany(CashBankTransfer::class, 'posted_by');
    }
}
