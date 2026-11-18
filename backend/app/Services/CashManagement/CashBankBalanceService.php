<?php

declare(strict_types=1);

namespace App\Services\CashManagement;

use App\Exceptions\Api\BusinessException;
use App\Repositories\CashManagement\Contracts\CashBankBalanceRepositoryInterface;
use App\Services\CashManagement\Contracts\CashBankBalanceServiceInterface;
use DateTimeImmutable;
use Illuminate\Support\Collection;

class CashBankBalanceService implements CashBankBalanceServiceInterface
{
    public function __construct(
        private readonly CashBankBalanceRepositoryInterface $repository,
    ) {}

    /**
     * Mengambil saldo seluruh rekening Kas/Bank.
     */
    public function getBalances(
        string $dateFrom,
        string $dateTo
    ): Collection {
        // 1. Normalisasi input tanggal.
        $dateFrom = trim($dateFrom);
        $dateTo = trim($dateTo);

        // 2. Validasi format tanggal.
        $this->validateDate($dateFrom);
        $this->validateDate($dateTo);

        // 3. Validasi rentang tanggal.
        if ($dateFrom > $dateTo) {
            throw new BusinessException(
                errorCode: 'CASH_BANK_BALANCE_DATE_RANGE_INVALID',
                status: 422,
            );
        }

        // 4. Ambil hasil perhitungan dari Repository.
        return $this->repository->getBalances(
            $dateFrom,
            $dateTo
        );
    }

    /**
     * Memastikan tanggal valid dengan format YYYY-MM-DD.
     */
    private function validateDate(string $date): void
    {
        $parsedDate = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $date
        );

        $errors = DateTimeImmutable::getLastErrors();

        $hasErrors = $errors !== false
            && (
                $errors['warning_count'] > 0
                || $errors['error_count'] > 0
            );

        if (
            $parsedDate === false
            || $hasErrors
            || $parsedDate->format('Y-m-d') !== $date
        ) {
            throw new BusinessException(
                errorCode: 'CASH_BANK_BALANCE_DATE_INVALID',
                status: 422,
            );
        }
    }
}
