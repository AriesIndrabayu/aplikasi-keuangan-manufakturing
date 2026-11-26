<?php

declare(strict_types=1);

namespace App\Services\Budget;

use App\Exceptions\Api\BusinessException;
use App\Exceptions\Api\ConflictException;
use App\Models\AccountingPeriod;
use App\Models\Budget;
use App\Models\BudgetLine;
use App\Repositories\Budget\BudgetLineRepository;
use App\Repositories\Budget\BudgetRepository;
use App\Services\Budget\Contracts\BudgetLineServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class BudgetLineService implements BudgetLineServiceInterface
{
    public function __construct(
        private readonly BudgetLineRepository $repository,
        private readonly BudgetRepository $budgetRepository,
    ) {}

    public function paginateByBudget(
        int $budgetId,
        int $perPage = 15
    ): LengthAwarePaginator {
        $this->findBudget($budgetId);

        return $this->repository->paginateByBudget($budgetId, $perPage);
    }

    public function create(int $budgetId, array $data): BudgetLine
    {
        return DB::transaction(function () use ($budgetId, $data): BudgetLine {
            $budget = $this->findBudgetForUpdate($budgetId);
            $this->ensureDraft($budget);
            $this->ensurePeriodBelongsToBudget(
                $budget,
                (int) $data['accounting_period_id']
            );

            $data['budget_id'] = $budget->id;
            $data['dimension_key'] = $this->makeDimensionKey(
                $data['cost_center_id'] ?? null,
                $data['department_id'] ?? null,
            );

            return $this->persistLine(
                fn (): BudgetLine => $this->repository->create($data)
            );
        });
    }

    public function update(
        int $budgetId,
        int $lineId,
        array $data
    ): BudgetLine {
        return DB::transaction(function () use (
            $budgetId,
            $lineId,
            $data
        ): BudgetLine {
            $budget = $this->findBudgetForUpdate($budgetId);
            $this->ensureDraft($budget);

            $line = $this->repository->findByIdForUpdate($lineId);

            if (! $line || $line->budget_id !== $budget->id) {
                throw (new ModelNotFoundException)->setModel(BudgetLine::class, [$lineId]);
            }

            unset($data['budget_id']);

            $periodId = (int) (
                $data['accounting_period_id'] ?? $line->accounting_period_id
            );

            $this->ensurePeriodBelongsToBudget($budget, $periodId);

            $costCenterId = array_key_exists('cost_center_id', $data)
                ? $data['cost_center_id']
                : $line->cost_center_id;

            $departmentId = array_key_exists('department_id', $data)
                ? $data['department_id']
                : $line->department_id;

            $data['dimension_key'] = $this->makeDimensionKey(
                $costCenterId,
                $departmentId,
            );

            return $this->persistLine(
                fn (): BudgetLine => $this->repository->update($line, $data)
            );
        });
    }

    public function delete(int $budgetId, int $lineId): void
    {
        DB::transaction(function () use ($budgetId, $lineId): void {
            $budget = $this->findBudgetForUpdate($budgetId);
            $this->ensureDraft($budget);

            $line = $this->repository->findByIdForUpdate($lineId);

            if (! $line || $line->budget_id !== $budget->id) {
                throw (new ModelNotFoundException)->setModel(BudgetLine::class, [$lineId]);
            }

            $this->repository->delete($line);
        });
    }

    private function findBudget(int $budgetId): Budget
    {
        $budget = $this->budgetRepository->findById($budgetId);

        if (! $budget) {
            throw (new ModelNotFoundException)->setModel(Budget::class, [$budgetId]);
        }

        return $budget;
    }

    private function findBudgetForUpdate(int $budgetId): Budget
    {
        $budget = $this->budgetRepository->findByIdForUpdateWithTrashed($budgetId);

        if (! $budget || $budget->trashed()) {
            throw (new ModelNotFoundException)->setModel(Budget::class, [$budgetId]);
        }

        return $budget;
    }

    private function ensureDraft(Budget $budget): void
    {
        if ($budget->status !== 'draft') {
            throw new BusinessException('BUDGET_NOT_EDITABLE', 422);
        }
    }

    private function ensurePeriodBelongsToBudget(
        Budget $budget,
        int $periodId
    ): void {
        $belongsToBudgetFiscalYear = AccountingPeriod::query()
            ->whereKey($periodId)
            ->where('fiscal_year_id', $budget->fiscal_year_id)
            ->exists();

        if (! $belongsToBudgetFiscalYear) {
            throw new BusinessException(
                'BUDGET_PERIOD_FISCAL_YEAR_MISMATCH',
                422
            );
        }
    }

    private function makeDimensionKey(
        int|string|null $costCenterId,
        int|string|null $departmentId
    ): string {
        return sprintf(
            'cc:%s|dept:%s',
            $costCenterId ?? '*',
            $departmentId ?? '*',
        );
    }

    private function persistLine(callable $operation): BudgetLine
    {
        try {
            return $operation();
        } catch (QueryException $exception) {
            $errorCode = $exception->errorInfo[1] ?? null;
            $isDuplicateBudgetLine = $errorCode === 1062
                && str_contains(
                    $exception->getMessage(),
                    'uq_budget_lines_scope'
                );

            if ($isDuplicateBudgetLine) {
                throw new ConflictException('BUDGET_LINE_DUPLICATE');
            }

            throw $exception;
        }
    }
}
