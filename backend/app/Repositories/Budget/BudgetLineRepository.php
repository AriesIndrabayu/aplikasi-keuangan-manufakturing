<?php

declare(strict_types=1);

namespace App\Repositories\Budget;

use App\Models\BudgetLine;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class BudgetLineRepository
{
    public function paginateByBudget(
        int $budgetId,
        int $perPage = 15
    ): LengthAwarePaginator {
        return BudgetLine::query()
            ->with([
                'accountingPeriod',
                'account',
                'costCenter',
                'department',
            ])
            ->where('budget_id', $budgetId)
            ->orderBy('accounting_period_id')
            ->orderBy('account_id')
            ->orderBy('dimension_key')
            ->paginate($perPage);
    }

    public function findById(int $id): ?BudgetLine
    {
        return BudgetLine::query()->find($id);
    }

    public function findByIdForUpdate(int $id): ?BudgetLine
    {
        return BudgetLine::query()
            ->lockForUpdate()
            ->find($id);
    }

    public function create(array $data): BudgetLine
    {
        return BudgetLine::query()->create($data)->refresh();
    }

    public function update(BudgetLine $item, array $data): BudgetLine
    {
        $item->update($data);

        return $item->refresh();
    }

    public function delete(BudgetLine $item): bool
    {
        return (bool) $item->delete();
    }
}
