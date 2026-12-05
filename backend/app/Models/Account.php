<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Account extends Model
{
    use HasFactory;
    use SoftDeletes;

    /**
     * Supported account types.
     */
    public const ACCOUNT_TYPES = [
        'asset',
        'liability',
        'equity',
        'revenue',
        'expense',
    ];

    public const ACCOUNT_CODE_PREFIX_MAP = [
        'asset' => '1',
        'liability' => '2',
        'equity' => '3',
        'revenue' => '4',
        'expense' => '5',
    ];

    public const ACCOUNT_CODE_LEVEL_PATTERNS = [
        1 => '/^[1-5]000$/',
        2 => '/^[1-5][1-9]00$/',
        3 => '/^[1-5][1-9]{2}0$/',
        4 => '/^[1-5][1-9]{3}$/',
    ];

    /**
     * Default normal balance by account type.
     */
    public const NORMAL_BALANCE_MAP = [
        'asset' => 'debit',
        'liability' => 'credit',
        'equity' => 'credit',
        'revenue' => 'credit',
        'expense' => 'debit',
    ];

    /**
     * Financial statement and section mapping.
     */
    public const REPORT_MAPPING_MAP = [
        'asset' => [
            'financial_statement' => 'balance_sheet',
            'section' => 'assets',
            'sub_sections' => [
                'current_assets',
                'non_current_assets',
            ],
        ],

        'liability' => [
            'financial_statement' => 'balance_sheet',
            'section' => 'liabilities',
            'sub_sections' => [
                'current_liabilities',
                'non_current_liabilities',
            ],
        ],

        'equity' => [
            'financial_statement' => 'balance_sheet',
            'section' => 'equity',
            'sub_sections' => [
                'share_capital',
                'retained_earnings',
            ],
        ],

        'revenue' => [
            'financial_statement' => 'income_statement',
            'section' => 'revenue',
            'sub_sections' => [
                'sales_revenue',
                'other_revenue',
            ],
        ],

        'expense' => [
            'financial_statement' => 'income_statement',
            'section' => 'expenses',
            'sub_sections' => [
                'cost_of_sales',
                'operating_expenses',
                'other_expenses',
            ],
        ],
    ];

    protected $fillable = [
        'parent_id',
        'code',
        'name',
        'account_type',
        'normal_balance',
        'report_mapping',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'report_mapping' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function cashBankAccount(): HasOne
    {
        return $this->hasOne(CashBankAccount::class);
    }

    public static function getAccountCodeLevel(string $code): ?int
    {
        foreach (self::ACCOUNT_CODE_LEVEL_PATTERNS as $level => $pattern) {
            if (preg_match($pattern, $code)) {
                return $level;
            }
        }

        return null;
    }

    public static function getExpectedCodePrefix(string $accountType): ?string
    {
        return self::ACCOUNT_CODE_PREFIX_MAP[$accountType] ?? null;
    }

    public function journalLines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }

    public function budgetLines(): HasMany
    {
        return $this->hasMany(BudgetLine::class);
    }
}
