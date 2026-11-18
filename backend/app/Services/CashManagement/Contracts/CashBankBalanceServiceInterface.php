<?php

declare(strict_types=1);

namespace App\Services\CashManagement\Contracts;

use Illuminate\Support\Collection;

interface CashBankBalanceServiceInterface
{
    /**
     * Mengambil saldo rekening Kas/Bank berdasarkan periode.
     *
     * @return Collection<int, object>
     */
    public function getBalances(
        string $dateFrom,
        string $dateTo
    ): Collection;
}
