<?php

declare(strict_types=1);

namespace App\Services\Budget\Contracts;

use App\Models\BudgetLine;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface BudgetLineServiceInterface
{
    public function paginateByBudget(
        int $budgetId,
        int $perPage = 15
    ): LengthAwarePaginator;

    public function create(int $budgetId, array $data): BudgetLine;

    public function update(
        int $budgetId,
        int $lineId,
        array $data
    ): BudgetLine;

    public function delete(int $budgetId, int $lineId): void;
}
