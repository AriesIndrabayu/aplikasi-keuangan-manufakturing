<?php

declare(strict_types=1);

namespace App\Services\CashManagement\Contracts;

use App\Models\CashBankTransaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface CashBankTransactionServiceInterface
{
    public function paginate(
        int $perPage = 15,
        ?string $search = null,
        ?string $transactionType = null,
        ?string $status = null
    ): LengthAwarePaginator;

    public function findById(int $id): ?CashBankTransaction;

    public function create(array $data): CashBankTransaction;

    public function update(
        CashBankTransaction $transaction,
        array $data
    ): CashBankTransaction;

    public function delete(CashBankTransaction $transaction): bool;

    public function paginateTrashed(
        int $perPage = 15,
        ?string $search = null,
        ?string $transactionType = null
    ): LengthAwarePaginator;

    public function post(int $id): CashBankTransaction;

    public function reverse(int $id): CashBankTransaction;

    public function restore(int $id): CashBankTransaction;

    public function forceDelete(int $id): void;
}
