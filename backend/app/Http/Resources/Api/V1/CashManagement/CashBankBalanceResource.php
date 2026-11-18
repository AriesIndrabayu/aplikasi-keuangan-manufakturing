<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1\CashManagement;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CashBankBalanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'cash_bank_account_id' => $this->cash_bank_account_id,
            'account_code' => $this->account_code,
            'account_name' => $this->account_name,
            'account_category' => $this->account_category,

            'coa_id' => $this->coa_id,
            'coa_code' => $this->coa_code,
            'coa_name' => $this->coa_name,

            'opening_debit' => $this->opening_debit,
            'opening_credit' => $this->opening_credit,
            'opening_balance' => $this->opening_balance,

            'period_debit' => $this->period_debit,
            'period_credit' => $this->period_credit,

            'net_movement' => $this->net_movement,
            'closing_balance' => $this->closing_balance,
        ];
    }
}
