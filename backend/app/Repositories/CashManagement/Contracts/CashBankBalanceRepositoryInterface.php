<?php

declare(strict_types=1);

namespace App\Repositories\CashManagement\Contracts;

use Illuminate\Support\Collection;

interface CashBankBalanceRepositoryInterface
{
    /**
     * Mengambil saldo seluruh rekening Kas/Bank
     * berdasarkan rentang tanggal.
     *
     * @return Collection<int, object>
     */
    public function getBalances(
        string $dateFrom,
        string $dateTo
    ): Collection;
}
