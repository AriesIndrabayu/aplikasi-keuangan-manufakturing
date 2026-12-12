<?php

declare(strict_types=1);

namespace App\Services\Master\Contracts;

use App\Models\Account;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface AccountServiceInterface
{
    public function paginate(
        int $perPage = 15,
        ?string $search = null,
        ?bool $isActive = null,
        ?array $accountTypes = null,
        ?int $level = null,
    ): LengthAwarePaginator;

    public function findById(int $id): ?Account;

    public function create(array $data): Account;

    public function update(Account $account, array $data): Account;

    public function delete(Account $account): bool;

    public function paginateTrashed(int $perPage = 15, ?string $search = null): LengthAwarePaginator;

    public function findTrashedById(int $id): ?Account;

    public function restore(Account $account): bool;

    public function forceDelete(Account $account): bool;
}
