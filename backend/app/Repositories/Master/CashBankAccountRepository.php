<?php

declare(strict_types=1);

namespace App\Repositories\Master;

use App\Models\CashBankAccount;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class CashBankAccountRepository
{
    public function paginate(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        return CashBankAccount::query()
            ->with('account')
            ->when($search, function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('bank_name', 'like', "%{$search}%")
                        ->orWhere('account_number', 'like', "%{$search}%")
                        ->orWhereHas('account', function ($accountQuery) use ($search) {
                            $accountQuery
                                ->where('code', 'like', "%{$search}%")
                                ->orWhere('name', 'like', "%{$search}%");
                        });
                });
            })
            ->orderBy('code')
            ->paginate($perPage);
    }

    public function findById(int $id): ?CashBankAccount
    {
        return CashBankAccount::query()
            ->with('account')
            ->find($id);
    }

    public function create(array $data): CashBankAccount
    {
        $cashBankAccount = CashBankAccount::query()->create($data);

        return $cashBankAccount->refresh()->load('account');
    }

    public function update(
        CashBankAccount $cashBankAccount,
        array $data
    ): CashBankAccount {
        $cashBankAccount->update($data);

        return $cashBankAccount->refresh()->load('account');
    }

    public function delete(CashBankAccount $cashBankAccount): bool
    {
        return (bool) $cashBankAccount->delete();
    }

    public function paginateTrashed(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        return CashBankAccount::onlyTrashed()
            ->with('account')
            ->when($search, function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('bank_name', 'like', "%{$search}%")
                        ->orWhere('account_number', 'like', "%{$search}%")
                        ->orWhereHas('account', function ($accountQuery) use ($search) {
                            $accountQuery
                                ->where('code', 'like', "%{$search}%")
                                ->orWhere('name', 'like', "%{$search}%");
                        });
                });
            })
            ->orderByDesc('deleted_at')
            ->paginate($perPage);
    }

    public function findTrashedById(int $id): ?CashBankAccount
    {
        return CashBankAccount::onlyTrashed()
            ->with('account')
            ->find($id);
    }

    public function restore(CashBankAccount $cashBankAccount): bool
    {
        return (bool) $cashBankAccount->restore();
    }

    public function forceDelete(CashBankAccount $cashBankAccount): bool
    {
        return (bool) $cashBankAccount->forceDelete();
    }
}
