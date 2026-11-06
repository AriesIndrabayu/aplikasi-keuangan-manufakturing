<?php

declare(strict_types=1);

namespace App\Repositories\Master;

use App\Models\AccountingPeriod;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class AccountingPeriodRepository
{
    public function paginate(int $perPage = 15, ?string $search = null): LengthAwarePaginator
    {
        return AccountingPeriod::query()->with('fiscalYear')
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('period_number', 'like', "%{$search}%")
                      ->orWhere('status', 'like', "%{$search}%")
                      ->orWhereHas('fiscalYear', fn ($fy) => $fy->where('code', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"));
                });
            })->orderBy('fiscal_year_id')->orderBy('period_number')->paginate($perPage);
    }
    public function findById(int $id): ?AccountingPeriod { return AccountingPeriod::query()->with('fiscalYear')->find($id); }
    public function create(array $data): AccountingPeriod { return AccountingPeriod::query()->create($data)->refresh()->load('fiscalYear'); }
    public function update(AccountingPeriod $item, array $data): AccountingPeriod { $item->update($data); return $item->refresh()->load('fiscalYear'); }
    public function delete(AccountingPeriod $item): bool { return (bool) $item->delete(); }
    public function paginateTrashed(int $perPage = 15, ?string $search = null): LengthAwarePaginator
    {
        return AccountingPeriod::onlyTrashed()->with('fiscalYear')->when($search, function ($query) use ($search) {
            $query->where(function ($q) use ($search) { $q->where('name', 'like', "%{$search}%")->orWhere('status', 'like', "%{$search}%")->orWhereHas('fiscalYear', fn ($fy) => $fy->where('code', 'like', "%{$search}%")); });
        })->orderByDesc('deleted_at')->paginate($perPage);
    }
    public function findTrashedById(int $id): ?AccountingPeriod { return AccountingPeriod::onlyTrashed()->with('fiscalYear')->find($id); }
    public function restore(AccountingPeriod $item): bool { return (bool) $item->restore(); }
    public function forceDelete(AccountingPeriod $item): bool { return (bool) $item->forceDelete(); }
}
