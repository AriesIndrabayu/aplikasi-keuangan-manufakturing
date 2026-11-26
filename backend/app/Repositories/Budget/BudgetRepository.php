<?php

declare(strict_types=1);

namespace App\Repositories\Budget;

use App\Models\Budget;
use App\Models\BudgetLine;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class BudgetRepository
{
    public function paginate(int $perPage = 15, ?string $search = null): LengthAwarePaginator
    {
        return Budget::query()
            ->with('fiscalYear')
            ->withSum('lines as total_amount', 'amount')
            ->when(
                $search,
                fn ($q) => $q->where(
                    fn ($s) => $s
                        ->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                )
            )
            ->orderByDesc('fiscal_year_id')
            ->orderBy('code')
            ->paginate($perPage);
    }

    public function findById(int $id): ?Budget
    {
        return Budget::query()
            ->with('fiscalYear')
            ->find($id);
    }

    public function findByIdForUpdate(int $id): ?Budget
    {
        return Budget::query()
            ->lockForUpdate()
            ->find($id);
    }

    public function create(array $data): Budget
    {
        return Budget::query()->create($data)->refresh();
    }

    public function update(Budget $item, array $data): Budget
    {
        $item->update($data);

        return $item->refresh();
    }

    public function delete(Budget $item): bool
    {
        return (bool) $item->delete();
    }

    public function paginateTrashed(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        return Budget::onlyTrashed()
            ->withSum('lines as total_amount', 'amount')
            ->with('fiscalYear')
            ->when(
                $search,
                fn ($q) => $q->where(
                    fn ($s) => $s
                        ->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                )
            )
            ->orderByDesc('deleted_at')
            ->paginate($perPage);
    }

    public function findByIdWithTrashed(int $id): ?Budget
    {
        return Budget::withTrashed()
            ->with('fiscalYear')
            ->find($id);
    }

    public function findByIdForUpdateWithTrashed(int $id): ?Budget
    {
        return Budget::withTrashed()
            ->lockForUpdate()
            ->find($id);
    }

    public function restore(Budget $item): bool
    {
        return (bool) $item->restore();
    }

    public function hasLines(int $budgetId): bool
    {
        return BudgetLine::query()
            ->where('budget_id', $budgetId)
            ->exists();
    }

    public function forceDelete(Budget $item): bool
    {
        return (bool) $item->forceDelete();
    }
}
