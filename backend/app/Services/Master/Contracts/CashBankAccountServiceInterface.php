<?php

declare(strict_types=1);

namespace App\Services\Master\Contracts;

use App\Models\CashBankAccount;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface CashBankAccountServiceInterface
{
    public function paginate(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator;

    public function findById(int $id): ?CashBankAccount;

    public function create(array $data): CashBankAccount;

    public function update(
        CashBankAccount $cashBankAccount,
        array $data
    ): CashBankAccount;

    public function delete(CashBankAccount $cashBankAccount): bool;

    public function paginateTrashed(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator;

    public function findTrashedById(int $id): ?CashBankAccount;

    public function restore(CashBankAccount $cashBankAccount): bool;

    public function forceDelete(CashBankAccount $cashBankAccount): bool;
}
