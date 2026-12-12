<?php

declare(strict_types=1);

namespace App\Repositories\Master;

use App\Models\Account;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class AccountRepository
{
    public function paginate(
        int $perPage = 15,
        ?string $search = null,
        ?bool $isActive = null,
        ?array $accountTypes = null,
        ?int $level = null
    ): LengthAwarePaginator {
        $levelPatterns = [
            1 => '^[1-5]000$',
            2 => '^[1-5][1-9]00$',
            3 => '^[1-5][1-9]{2}0$',
            4 => '^[1-5][1-9]{3}$',
        ];

        return Account::query()
            ->with('parent:id,code,name')
            ->when(
                $search !== null && $search !== '',
                function ($query) use ($search) {
                    $query->where(function ($query) use ($search) {
                        $query->where('code', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%")
                            ->orWhere('description', 'like', "%{$search}%");
                    });
                }
            )
            ->when(
                $isActive !== null,
                fn ($query) => $query->where('is_active', $isActive)
            )
            ->when(
                $accountTypes !== null && $accountTypes !== [],
                fn ($query) => $query->whereIn('account_type', $accountTypes)
            )
            ->when(
                $level !== null && isset($levelPatterns[$level]),
                fn ($query) => $query->whereRaw(
                    'code REGEXP ?',
                    [$levelPatterns[$level]]
                )
            )
            ->orderBy('code')
            ->paginate($perPage);
    }

    public function findById(int $id): ?Account
    {
        return Account::query()->with('parent:id,code,name')->find($id);
    }

    public function create(array $data): Account
    {
        $account = Account::query()->create($data);

        return $account->refresh()->load('parent:id,code,name');
    }

    public function update(Account $account, array $data): Account
    {
        $account->update($data);

        return $account->refresh()->load('parent:id,code,name');
    }

    public function delete(Account $account): bool
    {
        return (bool) $account->delete();
    }

    public function paginateTrashed(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        return Account::onlyTrashed()
            ->with(['parent' => fn ($query) => $query->withTrashed()->select('id', 'code', 'name')])
            ->when(
                $search !== null && $search !== '',
                function ($query) use ($search) {
                    $query->where(function ($query) use ($search) {
                        $query->where('code', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%")
                            ->orWhere('description', 'like', "%{$search}%");
                    });
                }
            )
            ->orderByDesc('deleted_at')
            ->paginate($perPage);
    }

    public function findTrashedById(int $id): ?Account
    {
        return Account::onlyTrashed()
            ->with(['parent' => fn ($query) => $query->withTrashed()->select('id', 'code', 'name')])
            ->find($id);
    }

    public function restore(Account $account): bool
    {
        return (bool) $account->restore();
    }

    public function forceDelete(Account $account): bool
    {
        return (bool) $account->forceDelete();
    }
}
