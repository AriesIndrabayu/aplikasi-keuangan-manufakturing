<?php

declare(strict_types=1);

namespace App\Services\Budget;

use App\Exceptions\Api\BusinessException;
use App\Models\Budget;
use App\Repositories\Budget\BudgetRepository;
use App\Services\Budget\Contracts\BudgetServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class BudgetService implements BudgetServiceInterface
{
    public function __construct(
        private readonly BudgetRepository $repository
    ) {}

    public function paginate(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        return $this->repository->paginate(
            max(1, min($perPage, 100)),
            $search
        );
    }

    public function findById(int $id): ?Budget
    {
        return $this->repository->findById($id);
    }

    public function findByIdWithTrashed(int $id): ?Budget
    {
        return $this->repository->findByIdWithTrashed($id);
    }

    public function create(array $data): Budget
    {
        return DB::transaction(function () use ($data) {
            // Status awal selalu draft. Aktivasi dilakukan melalui proses terpisah.
            $data['status'] = 'draft';
            $data['activated_at'] = null;

            return $this->repository->create($data);
        });
    }

    public function update(Budget $item, array $data): Budget
    {
        return DB::transaction(function () use ($item, $data) {
            $budget = $this->repository->findByIdForUpdate($item->id);

            if ($budget === null) {
                abort(404);
            }

            $this->ensureDraft($budget);

            // Status dan waktu aktivasi tidak dapat diubah melalui update umum.
            unset($data['status'], $data['activated_at']);

            return $this->repository->update($budget, $data);
        });
    }

    public function delete(Budget $item): bool
    {
        return DB::transaction(function () use ($item) {
            $budget = $this->repository->findByIdForUpdate($item->id);

            if ($budget === null) {
                abort(404);
            }

            $this->ensureDraft($budget);

            return $this->repository->delete($budget);
        });
    }

    public function paginateTrashed(
        int $perPage = 15,
        ?string $search = null
    ): LengthAwarePaginator {
        return $this->repository->paginateTrashed(
            max(1, min($perPage, 100)),
            $search
        );
    }

    public function restore(Budget $item): bool
    {
        return DB::transaction(function () use ($item) {
            $budget = $this->repository->findByIdForUpdateWithTrashed($item->id);

            if ($budget === null) {
                abort(404);
            }

            if (! $budget->trashed()) {
                abort(404);
            }

            $this->ensureDraft($budget);

            return $this->repository->restore($budget);
        });
    }

    public function forceDelete(Budget $item): bool
    {
        return DB::transaction(function () use ($item) {
            $budget = $this->repository->findByIdForUpdateWithTrashed($item->id);

            if ($budget === null) {
                abort(404);
            }

            if (! $budget->trashed()) {
                abort(404);
            }

            $this->ensureDraft($budget);

            if ($this->repository->hasLines($budget->id)) {
                throw new BusinessException('BUDGET_HAS_LINES', 422);
            }

            return $this->repository->forceDelete($budget);
        });
    }

    private function ensureDraft(Budget $budget): void
    {
        if ($budget->status !== 'draft') {
            throw new BusinessException(
                'BUDGET_NOT_EDITABLE',
                422,
                ['status' => $budget->status]
            );
        }
    }
}
